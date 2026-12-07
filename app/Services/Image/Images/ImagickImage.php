<?php

namespace App\Services\Image\Images;

use App\Contracts\Image\ImageInterface;
use Imagick;

class ImagickImage implements ImageInterface
{
    public function __construct(
        private Imagick $imagick
    ) {
    }

    public function getWidth(): int
    {
        return $this->imagick->getImageWidth();
    }

    public function getHeight(): int
    {
        return $this->imagick->getImageHeight();
    }

    public function isAnimated(): bool
    {
        return $this->imagick->getNumberImages() > 1;
    }

    public function resize(?int $width, ?int $height): ImageInterface
    {
        [$targetWidth, $targetHeight] = $this->resolveResizeDimensions($width, $height);

        $cloned = $this->isAnimated()
            ? $this->transformAnimatedFrames(function (Imagick $frame) use ($targetWidth, $targetHeight): void {
                $frame->resizeImage($targetWidth, $targetHeight, Imagick::FILTER_LANCZOS, 1);
            })
            : clone $this->imagick;

        if (! $this->isAnimated()) {
            $cloned->resizeImage($targetWidth, $targetHeight, Imagick::FILTER_LANCZOS, 1);
        }

        return new static($cloned);
    }

    public function crop(int $x, int $y, int $width, int $height): ImageInterface
    {
        $cloned = $this->isAnimated()
            ? $this->transformAnimatedFrames(function (Imagick $frame) use ($x, $y, $width, $height): void {
                $frame->cropImage($width, $height, $x, $y);
            })
            : clone $this->imagick;

        if (! $this->isAnimated()) {
            $cloned->cropImage($width, $height, $x, $y);
        }

        return new static($cloned);
    }

    public function fit(int $width, int $height): ImageInterface
    {
        return $this->fitFocus(50, 50, $width, $height);
    }

    public function smartFit(int $width, int $height): ImageInterface
    {
        // ImageMagick doesn't have built-in attention-based cropping
        // Fall back to regular fit operation
        return $this->fit($width, $height);
    }

    public function fitFocus(float $focusX, float $focusY, int $width, int $height): ImageInterface
    {
        $apply = function (Imagick $frame) use ($focusX, $focusY, $width, $height): void {
            $this->applyCover($frame, $width, $height, $focusX / 100, $focusY / 100);
        };

        if ($this->isAnimated()) {
            return new static($this->transformAnimatedFrames($apply));
        }

        $cloned = clone $this->imagick;
        $apply($cloned);

        return new static($cloned);
    }

    public function cropResize(int $x, int $y, int $width, int $height, int $targetWidth, int $targetHeight): ImageInterface
    {
        $cloned = $this->isAnimated()
            ? $this->transformAnimatedFrames(function (Imagick $frame) use ($x, $y, $width, $height, $targetWidth, $targetHeight): void {
                $frame->cropImage($width, $height, $x, $y);
                $frame->resizeImage($targetWidth, $targetHeight, Imagick::FILTER_LANCZOS, 1);
            })
            : clone $this->imagick;

        if (! $this->isAnimated()) {
            $cloned->cropImage($width, $height, $x, $y);
            $cloned->resizeImage($targetWidth, $targetHeight, Imagick::FILTER_LANCZOS, 1);
        }

        return new static($cloned);
    }

    public function toBuffer(string $format, array $options = []): string
    {
        $cloned = clone $this->imagick;

        if ($this->isAnimated()) {
            $cloned = $cloned->coalesceImages();

            if ($this->supportsAnimation($format)) {
                foreach ($cloned as $frame) {
                    $this->applyFormatOptionsToFrame($frame, $format, $options);
                }

                if ($format === 'gif') {
                    $cloned = $cloned->deconstructImages();
                }

                return $cloned->getImagesBlob();
            }

            $cloned->setFirstIterator();
        }

        $this->applyFormatOptionsToFrame($cloned, $format, $options);

        return $cloned->getImageBlob();
    }

    public function getResource(): Imagick
    {
        return $this->imagick;
    }

    /**
     * @return array{0: int, 1: int}
     */
    private function resolveResizeDimensions(?int $width, ?int $height): array
    {
        $originalWidth = $this->getWidth();
        $originalHeight = $this->getHeight();

        $scale = match (true) {
            $width !== null && $height !== null => min($width / $originalWidth, $height / $originalHeight),
            $width !== null => $width / $originalWidth,
            $height !== null => $height / $originalHeight,
            default => 1.0,
        };

        $scale = max(min($scale, 1.0), 0.0001);

        return [
            max((int) round($originalWidth * $scale), 1),
            max((int) round($originalHeight * $scale), 1),
        ];
    }

    private function transformAnimatedFrames(callable $transform): Imagick
    {
        $sequence = (clone $this->imagick)->coalesceImages();

        foreach ($sequence as $frame) {
            $transform($frame);
            $frame->setImagePage(0, 0, 0, 0);
        }

        return $sequence;
    }

    /**
     * Crop the frame to the target's aspect ratio around the focus (0 to 1 on
     * each axis), then scale it to exactly the target. Scaling first would
     * turn a 1x50000 pixel strip into a 1000x50000000 bitmap before the crop.
     */
    private function applyCover(Imagick $frame, int $width, int $height, float $focusX, float $focusY): void
    {
        $sourceWidth = $frame->getImageWidth();
        $sourceHeight = $frame->getImageHeight();
        $scale = max($width / $sourceWidth, $height / $sourceHeight);

        $regionWidth = max(1, min($sourceWidth, (int) round($width / $scale)));
        $regionHeight = max(1, min($sourceHeight, (int) round($height / $scale)));
        $left = (int) round($focusX * $sourceWidth - $regionWidth / 2);
        $top = (int) round($focusY * $sourceHeight - $regionHeight / 2);

        $frame->cropImage(
            $regionWidth,
            $regionHeight,
            max(0, min($left, $sourceWidth - $regionWidth)),
            max(0, min($top, $sourceHeight - $regionHeight)),
        );
        $frame->setImagePage(0, 0, 0, 0);
        $frame->resizeImage($width, $height, Imagick::FILTER_LANCZOS, 1);
    }

    private function applyFormatOptionsToFrame(Imagick $frame, string $format, array $options): void
    {
        $frame->setImageFormat($format);

        // Drop EXIF, XMP, IPTC and comments. The colour profile stays: Imagick
        // ships no sRGB profile to convert a wide-gamut source to, and
        // stripImage() would take the profile along.
        foreach ($frame->getImageProfiles('*', false) as $profile) {
            if ($profile !== 'icc') {
                $frame->removeImageProfile($profile);
            }
        }

        foreach ($frame->getImageProperties('*', false) as $property) {
            $frame->deleteImageProperty($property);
        }

        switch ($format) {
            case 'webp':
            case 'jpg':
            case 'jpeg':
                if (isset($options['quality'])) {
                    $frame->setImageCompressionQuality($options['quality']);
                }
                break;
            case 'png':
                if (isset($options['quality'])) {
                    $pngQuality = round((100 - $options['quality']) / 10);
                    $frame->setImageCompressionQuality($pngQuality);
                }
                break;
        }
    }

    private function supportsAnimation(string $format): bool
    {
        return \in_array($format, ['gif', 'webp'], true);
    }
}

<?php

namespace App\Services\Image;

use App\Contracts\Image\ImageDriverInterface;
use App\Contracts\Image\ImageInterface;
use App\Exceptions\ImageSourceTooLargeException;
use App\Services\Image\Drivers\ImagickDriver;
use App\Services\Image\Drivers\VipsDriver;
use App\Services\Image\Dto\ImageTransformation;
use App\Support\ExecutionTime;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Manager;
use Jcupitt\Vips\Image as VipsImageLib;

class ImageTransformationManager extends Manager
{
    /** Large sources take a while to decode; the request limit is 59 seconds. */
    private const MAX_PROCESSING_SECONDS = 300;

    public function __construct($app)
    {
        parent::__construct($app);
    }

    /**
     * Get the default driver name
     */
    public function getDefaultDriver(): string
    {
        return $this->config->get('ilum.driver', 'vips');
    }

    /**
     * Create the VIPS driver
     */
    protected function createVipsDriver(): ImageDriverInterface
    {
        return $this->container->make(VipsDriver::class);
    }

    /**
     * Create the ImageMagick driver
     */
    protected function createImagickDriver(): ImageDriverInterface
    {
        return $this->container->make(ImagickDriver::class);
    }

    /**
     * Guard against decompression bombs: a tiny compressed file can declare
     * dimensions that blow up memory when decoded. getimagesize only reads the
     * header, so this is cheap.
     *
     * Returns null when even a single frame is over the cap, true when only the
     * first frame fits (a long animation decodes every frame into memory, so
     * its frames share the smaller max_animation_pixels budget), and false
     * when the whole source can be decoded. Unknown dimensions pass, so the
     * driver can still try formats getimagesize doesn't understand. SVG is the
     * exception, see svgPixels().
     */
    private function firstFrameOnly(string $tempFile): ?bool
    {
        if ($this->exceedsSourcePixelLimit($tempFile)) {
            return null;
        }

        $maxPixels = (int) $this->config->get('ilum.max_animation_pixels', 100_000_000);
        $info = @getimagesize($tempFile);

        if ($maxPixels <= 0 || $info === false || ! isset($info[0], $info[1])) {
            return false;
        }

        $framePixels = $info[0] * $info[1];

        return $framePixels * $this->frameCount($tempFile) > $maxPixels;
    }

    public function exceedsSourcePixelLimit(string $path): bool
    {
        $maxPixels = (int) $this->config->get('ilum.max_source_pixels', 300_000_000);

        if ($maxPixels <= 0) {
            return false;
        }

        $info = @getimagesize($path);

        if ($info !== false && isset($info[0], $info[1])) {
            return $maxPixels < $info[0] * $info[1];
        }

        $svgPixels = $this->svgPixels($path);

        return $svgPixels !== null && $maxPixels < $svgPixels;
    }

    /**
     * The pixels an SVG rasterizes to, which getimagesize cannot tell: the size
     * its root element declares through width and height or the viewBox. Null
     * when the file is not an SVG. An SVG that declares no size counts as
     * unbounded, since its drawing then decides how large it renders.
     */
    private function svgPixels(string $path): ?float
    {
        $reader = new \XMLReader;

        if (! @$reader->open($path, null, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING)) {
            return null;
        }

        try {
            while (@$reader->read()) {
                if ($reader->nodeType !== \XMLReader::ELEMENT) {
                    continue;
                }

                if (strtolower($reader->localName) !== 'svg') {
                    return null;
                }

                $width = $this->svgLength($reader->getAttribute('width'));
                $height = $this->svgLength($reader->getAttribute('height'));

                if ($width !== null && $height !== null) {
                    return $width * $height;
                }

                $viewBox = preg_split('/[\s,]+/', trim((string) $reader->getAttribute('viewBox'))) ?: [];

                return count($viewBox) === 4 && is_numeric($viewBox[2]) && is_numeric($viewBox[3])
                    ? abs((float) $viewBox[2] * (float) $viewBox[3])
                    : INF;
            }
        } finally {
            $reader->close();
        }

        return null;
    }

    /** An absolute SVG length in pixels, or null for a missing or relative one. */
    private function svgLength(?string $value): ?float
    {
        if (! preg_match('/^\s*([0-9]*\.?[0-9]+(?:e[+-]?[0-9]+)?)\s*(px|pt|pc|mm|cm|in)?\s*$/i', (string) $value, $match)) {
            return null;
        }

        $perUnit = ['px' => 1.0, 'pt' => 4 / 3, 'pc' => 16.0, 'mm' => 96 / 25.4, 'cm' => 96 / 2.54, 'in' => 96.0];

        return (float) $match[1] * $perUnit[strtolower($match[2] ?? 'px')];
    }

    /**
     * Number of frames in an animated source, or 1 when it is a still image or
     * the count can't be determined.
     */
    private function frameCount(string $tempFile): int
    {
        try {
            if (class_exists(VipsImageLib::class)) {
                return max(1, (int) VipsImageLib::newFromFile($tempFile, ['access' => 'sequential'])->get('n-pages'));
            }

            if (class_exists(\Imagick::class)) {
                // pingImage reads the headers only; the constructor decoded every frame.
                $imagick = new \Imagick;
                $imagick->pingImage($tempFile);

                return max(1, $imagick->getNumberImages());
            }
        } catch (\Throwable) {
            // Unreadable or single-frame format; fall through to the still-image count.
        }

        return 1;
    }

    /**
     * Process an image using the specified operation. Null means the source
     * file is missing. A source that exists and cannot be processed throws.
     *
     * @throws ImageSourceTooLargeException
     */
    public function processImage(
        FilesystemAdapter $disk,
        string $fullPath,
        ImageTransformation $transformation,
    ): ?array {
        if (! $disk->exists($fullPath)) {
            Log::error("Image not found: {$fullPath}");

            return null;
        }

        try {
            return ExecutionTime::extend(self::MAX_PROCESSING_SECONDS, fn (): ?array => $this->transform($fullPath, $disk, $transformation));
        } catch (ImageSourceTooLargeException $e) {
            throw $e;
        } catch (\Throwable $e) {
            Log::error("Image processing error: {$e->getMessage()}", [
                'path' => $fullPath,
                'operation' => $transformation->operation,
                'params' => $transformation->params,
                'driver' => $this->getDefaultDriver(),
            ]);

            throw $e;
        }
    }

    /**
     * @return array{data: string, format: string, mime: mixed}|null
     */
    private function transform(string $fullPath, FilesystemAdapter $disk, ImageTransformation $transformation): ?array
    {
        $tempFile = null;

        try {
            $driver = $this->driver();
            $tempFile = $this->copySourceToTemporaryFile($disk, $fullPath);
            if ($tempFile === null) {
                return null;
            }

            $firstFrameOnly = $this->firstFrameOnly($tempFile);

            if ($firstFrameOnly === null) {
                $maxPixels = (int) $this->config->get('ilum.max_source_pixels');

                Log::warning('Rejected oversized source image (possible decompression bomb)', [
                    'path' => $fullPath,
                    'max_source_pixels' => $maxPixels,
                ]);

                throw new ImageSourceTooLargeException($maxPixels);
            }

            // An animation too long to decode whole is still a legitimate image:
            // deliver its first frame instead of failing on every request.
            $image = $driver->loadFromFile($tempFile, $firstFrameOnly, $this->loadShrink($tempFile, $transformation));
            $this->assertOutputWithinLimit($image, $transformation, $tempFile);
            $outputFormat = $this->determineOutputFormat($transformation->format, $driver, $image);
            $processedImage = $this->applyOperation($image, $transformation);
            $options = $this->getFormatOptions($outputFormat, $transformation->quality);
            $buffer = $processedImage->toBuffer($outputFormat, $options);

            return [
                'data' => $buffer,
                'format' => $outputFormat,
                'mime' => $this->config->get("ilum.formats.{$outputFormat}.mime"),
            ];
        } finally {
            if ($tempFile !== null && file_exists($tempFile)) {
                unlink($tempFile);
            }
        }
    }

    /**
     * Every frame of an animation is transformed, so its output counts once
     * per frame. Checked before any frame is touched. `original` is left out:
     * it is the source itself, which the source limits already bound.
     *
     * @throws ImageSourceTooLargeException
     */
    private function assertOutputWithinLimit(ImageInterface $image, ImageTransformation $transformation, string $tempFile): void
    {
        $outputPixels = $this->outputPixels($image, $transformation);
        if ($outputPixels === null) {
            return;
        }

        $animated = $image->isAnimated();
        $maxPixels = (int) $this->config->get(
            $animated ? 'ilum.max_animation_output_pixels' : 'ilum.max_output_pixels',
            $animated ? 50_000_000 : 25_000_000,
        );

        if ($maxPixels > 0 && $outputPixels * ($animated ? $this->frameCount($tempFile) : 1) > $maxPixels) {
            throw ImageSourceTooLargeException::output($maxPixels);
        }
    }

    /** Pixels in one output frame, or null when the operation does not change the size. */
    private function outputPixels(ImageInterface $image, ImageTransformation $transformation): ?int
    {
        $params = $transformation->params;

        return match ($transformation->operation) {
            'fit', 'smartfit', 'fitfocus', 'crop' => (int) $params['width'] * (int) $params['height'],
            'cropresize' => (int) $params['targetWidth'] * (int) $params['targetHeight'],
            'resize' => $this->resizedPixels($image, $params['width'] ?? null, $params['height'] ?? null),
            default => null,
        };
    }

    /** A resize never upscales, so the output is at most the source frame. */
    private function resizedPixels(ImageInterface $image, ?int $width, ?int $height): int
    {
        $sourceWidth = $image->getWidth();
        $sourceHeight = $image->getHeight();

        $scale = match (true) {
            $width !== null && $height !== null => min($width / $sourceWidth, $height / $sourceHeight),
            $width !== null => $width / $sourceWidth,
            $height !== null => $height / $sourceHeight,
            default => 1.0,
        };
        $scale = min($scale, 1.0);

        return max(1, (int) round($sourceWidth * $scale)) * max(1, (int) round($sourceHeight * $scale));
    }

    /**
     * How far the source can be shrunk while it is decoded: 1, 2, 4 or 8. A
     * 100 MP photo scaled to a thumbnail then never exists as a full bitmap.
     * At least a factor of two is left for the resize itself, which filters
     * better than the decoder. Crops address source pixels, so they load at
     * full size.
     */
    private function loadShrink(string $tempFile, ImageTransformation $transformation): int
    {
        if (! \in_array($transformation->operation, ['resize', 'fit', 'smartfit', 'fitfocus'], true)) {
            return 1;
        }

        $info = @getimagesize($tempFile);
        $target = max((int) ($transformation->params['width'] ?? 0), (int) ($transformation->params['height'] ?? 0));

        if ($info === false || ! isset($info[0], $info[1]) || $target < 1) {
            return 1;
        }

        // The shorter source edge against the longer target edge never
        // overestimates, whatever the operation and the EXIF orientation.
        $factor = min($info[0], $info[1]) / $target;

        return match (true) {
            $factor >= 16 => 8,
            $factor >= 8 => 4,
            $factor >= 4 => 2,
            default => 1,
        };
    }

    /**
     * Apply the specified operation to the image
     */
    protected function applyOperation($image, ImageTransformation $transformation)
    {
        $params = $transformation->params;

        return match ($transformation->operation) {
            'original' => $image,
            'fit' => $image->fit($params['width'], $params['height']),
            'smartfit' => $image->smartFit($params['width'], $params['height']),
            'fitfocus' => $image->fitFocus($params['focusX'], $params['focusY'], $params['width'], $params['height']),
            'resize' => $image->resize($params['width'], $params['height']),
            'crop' => $image->crop($params['x'], $params['y'], $params['width'], $params['height']),
            'cropresize' => $image->cropResize(
                $params['x'],
                $params['y'],
                $params['width'],
                $params['height'],
                $params['targetWidth'],
                $params['targetHeight'],
            ),
            default => $image,
        };
    }

    /**
     * Determine the output format
     */
    protected function determineOutputFormat(
        ?string $requestedFormat,
        ImageDriverInterface $driver,
        ImageInterface $image,
    ): string {
        if ($requestedFormat && \in_array($requestedFormat, $driver->getSupportedFormats())) {
            return $requestedFormat;
        }

        $defaultFormat = $this->config->get('ilum.default_format', 'webp');

        if ($image->isAnimated() && ! $this->supportsAnimation($defaultFormat)) {
            return 'gif';
        }

        return $defaultFormat;
    }

    /**
     * Get format-specific options
     */
    protected function getFormatOptions(string $format, ?int $quality = null): array
    {
        $options = $this->config->get("ilum.formats.{$format}", []);

        if ($quality !== null) {
            $options['quality'] = $quality;
        }

        return $options;
    }

    protected function supportsAnimation(string $format): bool
    {
        return \in_array($format, ['gif', 'webp'], true);
    }

    protected function copySourceToTemporaryFile(FilesystemAdapter $disk, string $fullPath): ?string
    {
        $ext = pathinfo($fullPath, PATHINFO_EXTENSION);
        $tempFile = tempnam(sys_get_temp_dir(), 'ilum_');

        if ($tempFile === false) {
            Log::error("Failed to create temporary file for: {$fullPath}");

            return null;
        }

        $tempPath = $ext !== '' ? "{$tempFile}.{$ext}" : $tempFile;

        if ($tempPath !== $tempFile) {
            rename($tempFile, $tempPath);
        }

        $maxBytes = (int) $this->config->get('ilum.max_source_bytes', 512_000_000);

        if ($maxBytes > 0) {
            try {
                if ($disk->size($fullPath) > $maxBytes) {
                    @unlink($tempPath);
                    throw ImageSourceTooLargeException::bytes($maxBytes);
                }
            } catch (ImageSourceTooLargeException $e) {
                throw $e;
            } catch (\Throwable) {
                // Fall back to the streaming byte cap when size metadata is unavailable.
            }
        }

        $sourceStream = $disk->readStream($fullPath);
        $tempStream = $sourceStream ? fopen($tempPath, 'wb') : false;

        if (! $sourceStream || $tempStream === false) {
            if ($sourceStream) {
                fclose($sourceStream);
            }
            @unlink($tempPath);
            Log::error("Failed to copy the source for: {$fullPath}");

            return null;
        }

        try {
            // One byte past the limit tells an oversized source from one that fits exactly.
            $copied = stream_copy_to_stream($sourceStream, $tempStream, $maxBytes > 0 ? $maxBytes + 1 : null);
        } finally {
            fclose($sourceStream);
            fclose($tempStream);
        }

        if ($copied === false || ($maxBytes > 0 && $copied > $maxBytes)) {
            @unlink($tempPath);

            if ($copied === false) {
                Log::error("Failed to copy the source for: {$fullPath}");

                return null;
            }

            throw ImageSourceTooLargeException::bytes($maxBytes);
        }

        return $tempPath;
    }
}

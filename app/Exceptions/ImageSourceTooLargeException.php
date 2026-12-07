<?php

namespace App\Exceptions;

use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;

/**
 * The source image, or the output a transformation asks for, is over one of
 * the ilum limits. The file exists and is served untransformed, so this is
 * not a 404.
 */
class ImageSourceTooLargeException extends UnprocessableEntityHttpException
{
    public function __construct(int $maxPixels, ?string $message = null)
    {
        parent::__construct($message ?? sprintf('Image exceeds the %d megapixel limit for transformations', intdiv($maxPixels, 1_000_000)));
    }

    public static function output(int $maxPixels): self
    {
        return new self($maxPixels, sprintf('The requested output exceeds the %d megapixel limit', intdiv($maxPixels, 1_000_000)));
    }

    public static function bytes(int $maxBytes): self
    {
        return new self(0, sprintf('Image exceeds the %d MB limit for transformations', intdiv($maxBytes, 1_000_000)));
    }
}

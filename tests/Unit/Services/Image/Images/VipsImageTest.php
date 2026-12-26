<?php

namespace Tests\Unit\Services\Image\Images;

use App\Services\Image\Images\VipsImage;
use Jcupitt\Vips\Image as VipsImageLib;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class VipsImageTest extends TestCase
{
    #[Test]
    public function it_never_resizes_images_up(): void
    {
        $this->skipWhenVipsIsUnavailable();

        $image = $this->makeImage(800, 600);

        $resized = $image->resize(1200, 750);

        $this->assertSame(800, $resized->getWidth());
        $this->assertSame(600, $resized->getHeight());
    }

    #[Test]
    public function it_crops_an_elongated_source_before_it_scales_it(): void
    {
        $this->skipWhenVipsIsUnavailable();

        // Scaled to cover first, this strip would be a 1000 x 40 000 000 bitmap.
        $strip = $this->makeImage(1, 40_000);

        foreach ([$strip->fit(1000, 1000), $strip->fitFocus(50, 10, 1000, 1000), $strip->smartFit(1000, 1000)] as $fitted) {
            $this->assertSame([1000, 1000], [$fitted->getWidth(), $fitted->getHeight()]);
        }
    }

    #[Test]
    public function focus_fit_keeps_the_focus_in_the_frame(): void
    {
        $this->skipWhenVipsIsUnavailable();

        // Black on the left half, white on the right: a focus on the right shows white.
        $image = new VipsImage(VipsImageLib::black(100, 50)->insert(VipsImageLib::black(50, 50)->add(255), 50, 0));

        $fitted = $image->fitFocus(90, 50, 20, 20);

        $this->assertSame(255.0, $fitted->getResource()->avg());
    }

    #[Test]
    public function it_can_fit_images_to_larger_dimensions(): void
    {
        $this->skipWhenVipsIsUnavailable();

        $image = $this->makeImage(800, 600);

        $fitted = $image->fit(1200, 750);

        $this->assertSame(1200, $fitted->getWidth());
        $this->assertSame(750, $fitted->getHeight());
    }

    #[Test]
    public function smart_fit_keeps_a_subject_near_the_edge_of_a_panorama(): void
    {
        $this->skipWhenVipsIsUnavailable();

        $source = VipsImageLib::black(1200, 400)->insert(VipsImageLib::black(100, 100)->add(255), 50, 150);
        $image = new VipsImage($source);

        $fitted = $image->smartFit(200, 200);

        $this->assertSame([200, 200], [$fitted->getWidth(), $fitted->getHeight()]);
        $this->assertGreaterThan(10, $fitted->getResource()->avg());
    }

    #[Test]
    public function it_can_smart_fit_images_to_larger_dimensions(): void
    {
        $this->skipWhenVipsIsUnavailable();

        $image = $this->makeImage(800, 600);

        $fitted = $image->smartFit(1200, 750);

        $this->assertSame(1200, $fitted->getWidth());
        $this->assertSame(750, $fitted->getHeight());
    }

    #[Test]
    public function it_can_apply_focus_fit_to_larger_dimensions(): void
    {
        $this->skipWhenVipsIsUnavailable();

        $image = $this->makeImage(800, 600);

        $fitted = $image->fitFocus(50, 50, 1200, 750);

        $this->assertSame(1200, $fitted->getWidth());
        $this->assertSame(750, $fitted->getHeight());
    }

    private function makeImage(int $width, int $height): VipsImage
    {
        return new VipsImage(VipsImageLib::black($width, $height));
    }

    private function skipWhenVipsIsUnavailable(): void
    {
        try {
            VipsImageLib::black(1, 1);
        } catch (\Throwable) {
            $this->markTestSkipped('libvips is not available.');
        }
    }
}

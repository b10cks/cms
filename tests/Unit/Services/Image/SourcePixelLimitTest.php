<?php

namespace Tests\Unit\Services\Image;

use App\Exceptions\ImageSourceTooLargeException;
use App\Services\Image\Dto\ImageTransformation;
use App\Services\Image\ImageTransformationManager;
use Illuminate\Support\Facades\Storage;
use Jcupitt\Vips\Image as VipsImage;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * The pixel cap protects against decompression bombs. An animation whose
 * frames only add up past the cap is not a bomb, and used to fail on every
 * uncached request.
 */
class SourcePixelLimitTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        try {
            VipsImage::black(1, 1);
        } catch (\Throwable) {
            $this->markTestSkipped('libvips is not available.');
        }

        config(['ilum.driver' => 'vips', 'ilum.max_source_pixels' => 300, 'ilum.max_animation_pixels' => 300]);
        Storage::fake('images');
    }

    #[Test]
    public function an_animation_over_the_cap_is_delivered_as_its_first_frame(): void
    {
        // 10x10 frames: one fits the 300 pixel cap, all five do not.
        $this->putGif('animation.gif', 10, 10, frames: 5);

        $result = $this->process('animation.gif');

        $this->assertNotNull($result);
        $this->assertSame('image/gif', $result['mime']);

        $output = VipsImage::newFromBuffer($result['data'], '', ['n' => -1]);
        $this->assertSame([5, 5], [$output->width, $output->height]);
    }

    #[Test]
    public function an_animation_within_the_cap_keeps_every_frame(): void
    {
        config(['ilum.max_animation_pixels' => 500]);
        $this->putGif('animation.gif', 10, 10, frames: 5);

        $result = $this->process('animation.gif');

        $output = VipsImage::newFromBuffer($result['data'], '', ['n' => -1]);
        $this->assertSame(5, (int) $output->get('n-pages'));
    }

    #[Test]
    public function a_single_frame_over_the_cap_is_still_rejected(): void
    {
        $this->putGif('still.gif', 20, 20, frames: 1);

        $this->expectException(ImageSourceTooLargeException::class);

        $this->process('still.gif');
    }

    #[Test]
    public function an_svg_is_measured_by_the_size_it_declares(): void
    {
        $exceeds = function (string $root): bool {
            Storage::disk('images')->put('icon.svg', "<?xml version=\"1.0\"?>\n<!-- c -->\n{$root}<rect width=\"9\" height=\"9\"/></svg>");

            return app(ImageTransformationManager::class)->exceedsSourcePixelLimit(Storage::disk('images')->path('icon.svg'));
        };

        $this->assertFalse($exceeds('<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 10 10">'));
        $this->assertTrue($exceeds('<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100000 100000">'));
        $this->assertTrue($exceeds('<svg xmlns="http://www.w3.org/2000/svg" width="100" height="100">'));
        // No declared size: the drawing decides how large it renders.
        $this->assertTrue($exceeds('<svg xmlns="http://www.w3.org/2000/svg">'));
    }

    #[Test]
    public function the_output_of_every_frame_counts_against_the_output_cap(): void
    {
        config(['ilum.max_animation_pixels' => 500, 'ilum.max_animation_output_pixels' => 1_000]);
        $this->putGif('animation.gif', 10, 10, frames: 5);

        // 5 frames of 15x15 is 1125 pixels: over, although one frame is not.
        $this->expectException(ImageSourceTooLargeException::class);
        $this->expectExceptionMessage('requested output');

        $this->process('animation.gif', new ImageTransformation('fit', ['width' => 15, 'height' => 15], 'gif'));
    }

    #[Test]
    public function a_source_over_the_byte_cap_is_not_copied(): void
    {
        config(['ilum.max_source_bytes' => 10]);
        $this->putGif('animation.gif', 10, 10, frames: 1);
        $before = glob(sys_get_temp_dir().'/ilum_*') ?: [];

        try {
            $this->process('animation.gif');
            $this->fail('An oversized source was transformed.');
        } catch (ImageSourceTooLargeException $e) {
            $this->assertStringContainsString('MB limit', $e->getMessage());
        }

        $this->assertSame($before, glob(sys_get_temp_dir().'/ilum_*') ?: [], 'The temporary copy was left behind.');
    }

    /** @return array{data: string, format: string, mime: string}|null */
    private function process(string $path, ?ImageTransformation $transformation = null): ?array
    {
        return app(ImageTransformationManager::class)->processImage(
            Storage::disk('images'),
            $path,
            $transformation ?? new ImageTransformation('resize', ['width' => 5, 'height' => 5], 'gif'),
        );
    }

    private function putGif(string $path, int $width, int $height, int $frames): void
    {
        // Distinct frames, so the encoder can't collapse them into one.
        $strip = VipsImage::arrayjoin(
            array_map(fn (int $i) => VipsImage::black($width, $height)->add($i * 40), range(0, $frames - 1)),
            ['across' => 1],
        )->cast('uchar')->copy();
        $strip->set('page-height', $height);

        Storage::disk('images')->put($path, $strip->gifsave_buffer());
    }
}

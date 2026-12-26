<?php

use App\Services\Image\Drivers\ImagickDriver;
use App\Services\Image\Drivers\VipsDriver;

return [
    'default_format' => env('IMAGE_DEFAULT_FORMAT', 'webp'),

    // Absolute base URL for delivered media. When unset, AppConfigPayload
    // falls back to the SaaS CDN (saas edition) or APP_URL/ilum (self-hosted).
    'base_url' => env('IMAGE_BASE_URL'),

    'driver' => env('IMAGE_DRIVER', 'vips'),

    // Reject source images whose pixel count (width × height) exceeds this cap
    // before decoding, to guard against decompression bombs. 0 disables it.
    // 300 MP leaves room for medium format (100 to 150 MP) and pixel-shift
    // (240 MP) photos. A source that is not a JPEG being scaled down decodes
    // in full: about 1 GB at the cap.
    'max_source_pixels' => (int) env('IMAGE_MAX_SOURCE_PIXELS', 300_000_000),

    // An animation decodes every frame into memory, so its frames together get
    // a tighter budget. Over it, only the first frame is delivered.
    'max_animation_pixels' => (int) env('IMAGE_MAX_ANIMATION_PIXELS', 100_000_000),

    // The output a transformation may produce: width × height for a still,
    // times the frame count for an animation. Requests over it answer 422.
    'max_output_pixels' => (int) env('IMAGE_MAX_OUTPUT_PIXELS', 25_000_000),
    'max_animation_output_pixels' => (int) env('IMAGE_MAX_ANIMATION_OUTPUT_PIXELS', 50_000_000),

    // Sources larger than this are not copied for a transformation. 0 disables it.
    'max_source_bytes' => (int) env('IMAGE_MAX_SOURCE_BYTES', 512_000_000),

    'drivers' => [
        'vips' => [
            'class' => VipsDriver::class,
        ],
        'imagick' => [
            'class' => ImagickDriver::class,
        ],
    ],

    // Each quality is on its encoder's own scale. The defaults land on the same
    // perceived quality: AVIF 65 looks like WebP 80 and JPEG 80.
    'formats' => [
        'webp' => [
            'quality' => env('IMAGE_WEBP_QUALITY', 80),
            'mime' => 'image/webp',
        ],
        'avif' => [
            'quality' => env('IMAGE_AVIF_QUALITY', 65),
            'mime' => 'image/avif',
        ],
        'jpg' => [
            'quality' => env('IMAGE_JPG_QUALITY', 80),
            'mime' => 'image/jpeg',
        ],
        'png' => [
            'mime' => 'image/png',
        ],
        'gif' => [
            'mime' => 'image/gif',
        ],
    ],

    'cache' => [
        'duration' => env('IMAGE_CACHE_DURATION', 31536000),

        // Transformed images are content-addressed by their URL, so they can
        // safely be immutable.
        'immutable' => env('IMAGE_CACHE_IMMUTABLE', true),

        // Untransformed files are served under a path that only *usually*
        // changes when the file does, so they stay revalidatable via ETag.
        'passthrough_immutable' => env('IMAGE_CACHE_PASSTHROUGH_IMMUTABLE', false),

        // A poster URL is stable across poster changes unless the caller pins
        // a version, so unpinned poster requests get a short TTL.
        'poster_duration' => env('IMAGE_CACHE_POSTER_DURATION', 3600),
    ],

    // Requests per minute per IP for the (unauthenticated) delivery routes.
    // A content-heavy page pulls many assets at once, so this is generous.
    'rate_limit' => (int) env('IMAGE_RATE_LIMIT', 600),

    'stream' => [
        // Bytes copied from storage to the client per iteration when streaming
        // a (possibly ranged) file.
        'chunk_size' => (int) env('IMAGE_STREAM_CHUNK_SIZE', 1048576),

        // Ceiling on a single transfer. Long enough for a large file over a
        // slow connection, short enough that a stalled client eventually
        // releases its worker. 0 or less falls back to 900: under FrankenPHP
        // 0 does not lift the 59 second request limit (see App\Support\ExecutionTime).
        'max_seconds' => (int) env('IMAGE_STREAM_MAX_SECONDS', 900),
    ],

    'max_dimensions' => [
        'width' => env('IMAGE_MAX_WIDTH', 5000),
        'height' => env('IMAGE_MAX_HEIGHT', 5000),
    ],
];

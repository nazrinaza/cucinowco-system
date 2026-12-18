<?php

namespace Tests\Unit;

use App\Support\YouTube;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class YouTubeTest extends TestCase
{
    public static function links(): array
    {
        return [
            'bare id' => ['dQw4w9WgXcQ', 'dQw4w9WgXcQ'],
            'watch' => ['https://www.youtube.com/watch?v=dQw4w9WgXcQ', 'dQw4w9WgXcQ'],
            'watch with extras' => ['https://youtube.com/watch?feature=share&v=dQw4w9WgXcQ&t=30s', 'dQw4w9WgXcQ'],
            'short link' => ['https://youtu.be/dQw4w9WgXcQ?si=abc123', 'dQw4w9WgXcQ'],
            'shorts' => ['https://www.youtube.com/shorts/dQw4w9WgXcQ', 'dQw4w9WgXcQ'],
            'embed' => ['https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ', 'dQw4w9WgXcQ'],
            'mobile' => ['https://m.youtube.com/watch?v=dQw4w9WgXcQ', 'dQw4w9WgXcQ'],
            'empty' => ['', null],
            'other site' => ['https://vimeo.com/123456789', null],
            'look-alike host' => ['https://evil.example/watch?v=dQw4w9WgXcQ', null],
            'script' => ['"><script>alert(1)</script>', null],
        ];
    }

    public function test_it_flags_shorts_links(): void
    {
        $this->assertTrue(YouTube::isShort('https://youtube.com/shorts/khECXfUMSWk'));
        $this->assertFalse(YouTube::isShort('https://youtu.be/khECXfUMSWk'));
        $this->assertFalse(YouTube::isShort('https://evil.example/shorts/khECXfUMSWk'));
    }

    #[DataProvider('links')]
    public function test_it_extracts_only_real_youtube_ids(string $value, ?string $expected): void
    {
        $this->assertSame($expected, YouTube::id($value));
    }
}

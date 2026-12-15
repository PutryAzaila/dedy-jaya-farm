<?php

namespace Tests\Unit\Support;

use App\Support\YouTube;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class YouTubeTest extends TestCase
{
    /**
     * @return array<string, array{string, string}>
     */
    public static function validLinks(): array
    {
        return [
            'watch link' => ['https://www.youtube.com/watch?v=dQw4w9WgXcQ', 'dQw4w9WgXcQ'],
            'watch link with extra params' => ['https://www.youtube.com/watch?v=dQw4w9WgXcQ&t=42s', 'dQw4w9WgXcQ'],
            'bare domain' => ['https://youtube.com/watch?v=dQw4w9WgXcQ', 'dQw4w9WgXcQ'],
            'mobile domain' => ['https://m.youtube.com/watch?v=dQw4w9WgXcQ', 'dQw4w9WgXcQ'],
            'short link' => ['https://youtu.be/dQw4w9WgXcQ', 'dQw4w9WgXcQ'],
            'short link with share param' => ['https://youtu.be/dQw4w9WgXcQ?si=abc123', 'dQw4w9WgXcQ'],
            'shorts' => ['https://www.youtube.com/shorts/aB3_-9xYz01', 'aB3_-9xYz01'],
            'embed' => ['https://www.youtube.com/embed/dQw4w9WgXcQ', 'dQw4w9WgXcQ'],
            'live' => ['https://www.youtube.com/live/dQw4w9WgXcQ?feature=share', 'dQw4w9WgXcQ'],
            'http scheme' => ['http://youtu.be/dQw4w9WgXcQ', 'dQw4w9WgXcQ'],
            'uppercase host' => ['https://WWW.YOUTUBE.COM/watch?v=dQw4w9WgXcQ', 'dQw4w9WgXcQ'],
        ];
    }

    #[DataProvider('validLinks')]
    public function test_valid_youtube_links_become_nocookie_embeds(string $url, string $videoId): void
    {
        $this->assertSame($videoId, YouTube::videoId($url));
        $this->assertSame('https://www.youtube-nocookie.com/embed/'.$videoId, YouTube::embed($url));
    }

    /**
     * @return array<string, array{?string}>
     */
    public static function invalidLinks(): array
    {
        return [
            'null' => [null],
            'empty' => [''],
            'not a url' => ['video sapi saya'],
            'other host' => ['https://vimeo.com/123456789'],
            'lookalike host' => ['https://youtube.com.evil.test/watch?v=dQw4w9WgXcQ'],
            'id too short' => ['https://youtu.be/abc'],
            'id too long' => ['https://www.youtube.com/watch?v=dQw4w9WgXcQQ'],
            'id with bad characters' => ['https://www.youtube.com/watch?v=dQw4w9Wg$cQ'],
            'channel page' => ['https://www.youtube.com/@dedyjayafarm'],
            'watch without id' => ['https://www.youtube.com/watch'],
            'javascript scheme' => ['javascript://youtube.com/watch?v=dQw4w9WgXcQ'],
            'ftp scheme' => ['ftp://youtu.be/dQw4w9WgXcQ'],
        ];
    }

    #[DataProvider('invalidLinks')]
    public function test_invalid_links_are_rejected(?string $url): void
    {
        $this->assertNull(YouTube::embed($url));
    }

    public function test_validation_rule_fails_with_indonesian_message(): void
    {
        $messages = [];
        $fail = function (string $message) use (&$messages): void {
            $messages[] = $message;
        };

        (YouTube::rule())('youtube_url', 'https://vimeo.com/1', $fail);
        (YouTube::rule())('youtube_url', 'https://youtu.be/dQw4w9WgXcQ', $fail);

        $this->assertSame([YouTube::INVALID_MESSAGE], $messages);
    }
}

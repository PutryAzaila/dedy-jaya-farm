<?php

namespace App\Services\Seo;

/**
 * robots.txt per environment: everything blocked outside production; in production
 * public pages are open to search engines and AI crawlers, private areas are not.
 */
class RobotsTxtService
{
    /** @var list<string> */
    public const array PRIVATE_PATHS = ['/dashboard', '/api/', '/setup', '/login', '/admin', '/*?*sort='];

    /** AI crawlers explicitly welcomed (each needs its own group, so private paths are repeated). */
    public const array AI_CRAWLERS = [
        'GPTBot', 'OAI-SearchBot', 'ChatGPT-User', 'ClaudeBot', 'Claude-SearchBot', 'Claude-User',
        'Google-Extended', 'PerplexityBot', 'Applebot-Extended',
    ];

    public function render(bool $production): string
    {
        if (! $production) {
            return "User-agent: *\nDisallow: /\n";
        }

        $text = $this->group(['*']);
        $text .= "\n".$this->group(self::AI_CRAWLERS);

        return $text."\nSitemap: ".url('/sitemap.xml')."\n";
    }

    /**
     * @param  list<string>  $agents
     */
    private function group(array $agents): string
    {
        $text = '';

        foreach ($agents as $agent) {
            $text .= 'User-agent: '.$agent."\n";
        }

        $text .= "Allow: /\n";

        foreach (self::PRIVATE_PATHS as $path) {
            $text .= 'Disallow: '.$path."\n";
        }

        return $text;
    }
}

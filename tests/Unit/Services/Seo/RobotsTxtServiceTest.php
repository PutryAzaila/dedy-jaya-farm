<?php

namespace Tests\Unit\Services\Seo;

use App\Services\Seo\RobotsTxtService;
use Tests\TestCase;

class RobotsTxtServiceTest extends TestCase
{
    public function test_non_production_blocks_everything_and_has_no_sitemap(): void
    {
        $text = (new RobotsTxtService)->render(false);

        $this->assertSame("User-agent: *\nDisallow: /\n", $text);
        $this->assertStringNotContainsString('Sitemap:', $text);
    }

    public function test_production_opens_public_pages_but_not_private_areas_for_every_agent(): void
    {
        $text = (new RobotsTxtService)->render(true);

        $this->assertStringStartsWith("User-agent: *\nAllow: /\n", $text);

        foreach (RobotsTxtService::PRIVATE_PATHS as $path) {
            $this->assertStringContainsString('Disallow: '.$path."\n", $text);
        }

        $this->assertStringNotContainsString("Disallow: /\n", $text);
    }

    public function test_production_welcomes_each_ai_crawler_in_its_own_group_repeating_private_paths(): void
    {
        $text = (new RobotsTxtService)->render(true);
        $groups = explode("\n\n", trim($text));

        foreach (['GPTBot', 'ClaudeBot', 'PerplexityBot', 'Google-Extended'] as $bot) {
            $this->assertStringContainsString('User-agent: '.$bot."\n", $text);
        }

        $aiGroup = $groups[1];
        $this->assertSame(count(RobotsTxtService::AI_CRAWLERS), substr_count($aiGroup, 'User-agent:'));
        $this->assertSame(count(RobotsTxtService::PRIVATE_PATHS), substr_count($aiGroup, 'Disallow:'));
    }

    public function test_production_ends_with_the_absolute_sitemap_line(): void
    {
        $text = (new RobotsTxtService)->render(true);

        $this->assertStringEndsWith('Sitemap: '.url('/sitemap.xml')."\n", $text);
        $this->assertMatchesRegularExpression('#^Sitemap: https?://#m', $text);
    }
}

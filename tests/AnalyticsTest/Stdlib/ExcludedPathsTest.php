<?php declare(strict_types=1);

namespace AnalyticsTest\Stdlib;

use Analytics\Stdlib\ExcludedPaths;
use PHPUnit\Framework\TestCase;

class ExcludedPathsTest extends TestCase
{
    /**
     * @dataProvider providerPaths
     */
    public function testFind(string $path, ?string $expected): void
    {
        $this->assertSame($expected, ExcludedPaths::find($path, [
            '/bot-challenge',
            '/api',
            '*/rss',
            '*/sitemap-*.xml',
        ]));
    }

    public function providerPaths(): array
    {
        return [
            'exact' => ['/bot-challenge', '/bot-challenge'],
            'prefix' => ['/api/items', '/api'],
            'other prefix' => ['/api-local/items', null],
            'end' => ['/s/site/search/rss', '*/rss'],
            'inside' => ['/s/site/rss/2', '*/rss'],
            'star inside' => ['/s/site/sitemap-2.xml', '*/sitemap-*.xml'],
            'page' => ['/s/site/page/about', null],
            'root' => ['/', null],
        ];
    }

    public function testEmptyListMatchesNothing(): void
    {
        $this->assertNull(ExcludedPaths::find('/bot-challenge', ['', '/', '*']));
    }
}

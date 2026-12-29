<?php

namespace Hgabka\SeoBundle\Tests\Sitemap;

use DateTimeImmutable;
use Hgabka\SeoBundle\Sitemap\SitemapBuilder;
use Hgabka\SeoBundle\Sitemap\SitemapProviderInterface;
use Hgabka\SeoBundle\Sitemap\SitemapUrl;
use LogicException;
use PHPUnit\Framework\TestCase;

/**
 * @coversNothing
 */
class SitemapBuilderTest extends TestCase
{
    public function testLanguagesAreLinkedAndPathsGetTheHost(): void
    {
        $xml = $this->builder([$this->provider('products', [new SitemapUrl(['en' => '/en/chair', 'hu' => '/szek'], new DateTimeImmutable('2026-03-04'))])])
            ->build('https://shop.test', static fn (): string => '');

        $this->assertSame(2, substr_count($xml, '<url>'));
        $this->assertStringContainsString('<loc>https://shop.test/szek</loc>', $xml);
        $this->assertStringContainsString('<lastmod>2026-03-04</lastmod>', $xml);
        $this->assertStringContainsString('hreflang="x-default" href="https://shop.test/szek"', $xml);
        $this->assertNotFalse(simplexml_load_string($xml));
    }

    public function testEveryLanguageCanHaveItsOwnDate(): void
    {
        $url = new SitemapUrl(['en' => '/en', 'hu' => '/'], ['en' => new DateTimeImmutable('2026-01-02'), 'hu' => new DateTimeImmutable('2026-05-06')]);
        $xml = $this->builder([$this->provider('a', [$url])])->build('https://shop.test', static fn (): string => '');

        $this->assertStringContainsString("<loc>https://shop.test/en</loc>\n        <lastmod>2026-01-02</lastmod>", $xml);
        $this->assertStringContainsString("<loc>https://shop.test/</loc>\n        <lastmod>2026-05-06</lastmod>", $xml);
    }

    public function testSpecialCharactersAreEscaped(): void
    {
        $xml = $this->builder([$this->provider('a', [new SitemapUrl(['hu' => 'https://x.test/?a=1&b=<2>'])])])
            ->build('https://shop.test', static fn (): string => '');

        $this->assertStringContainsString('?a=1&amp;b=&lt;2&gt;', $xml);
        $this->assertStringNotContainsString('hreflang', $xml);
    }

    public function testAboveTheLimitTheMainFileIsAnIndex(): void
    {
        $urls = static fn (string $prefix, int $count): array => array_map(static fn (int $i): SitemapUrl => new SitemapUrl(['hu' => "/$prefix$i"]), range(1, $count));
        $builder = $this->builder([$this->provider('products', $urls('p', 5)), $this->provider('pages', $urls('c', 1))], 2);

        $index = $builder->build('https://shop.test', static fn (string $name, int $page): string => "https://shop.test/sitemap-$name-$page.xml");

        $this->assertStringContainsString('<sitemapindex', $index);
        $this->assertSame(4, substr_count($index, '<sitemap>'));
        $this->assertStringContainsString('sitemap-products-3.xml', $index);
        $this->assertStringContainsString('/p5</loc>', (string) $builder->buildPart('https://shop.test', 'products', 3));
        $this->assertSame(2, substr_count((string) $builder->buildPart('https://shop.test', 'products', 2), '<url>'));
        $this->assertNull($builder->buildPart('https://shop.test', 'products', 4));
        $this->assertNull($builder->buildPart('https://shop.test', 'nothing', 1));
    }

    public function testTwoProvidersCannotShareAName(): void
    {
        $this->expectException(LogicException::class);

        $this->builder([$this->provider('a', []), $this->provider('a', [])])->build('https://shop.test', static fn (): string => '');
    }

    /**
     * @param list<SitemapProviderInterface> $providers
     */
    private function builder(array $providers, int $limit = 50000): SitemapBuilder
    {
        return new SitemapBuilder($providers, 'hu', $limit);
    }

    /**
     * @param list<SitemapUrl> $urls
     */
    private function provider(string $name, array $urls): SitemapProviderInterface
    {
        $provider = $this->createStub(SitemapProviderInterface::class);
        $provider->method('getName')->willReturn($name);
        $provider->method('getUrls')->willReturn($urls);

        return $provider;
    }
}

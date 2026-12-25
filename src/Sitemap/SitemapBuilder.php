<?php

namespace Hgabka\SeoBundle\Sitemap;

use Generator;
use LogicException;
use XMLWriter;

/**
 * Builds the XML of the sitemap from the providers. Everything is one file while it fits into one, above that
 * the main file becomes an index of files per provider.
 */
readonly class SitemapBuilder
{
    private const string NAMESPACE = 'http://www.sitemaps.org/schemas/sitemap/0.9';

    /**
     * @param iterable<SitemapProviderInterface> $providers
     * @param int                                $limit     most entries of one file (the protocol allows 50000)
     */
    public function __construct(
        private iterable $providers,
        private string $defaultLocale,
        private int $limit = 50000,
    ) {
    }

    /**
     * The main file: all the entries, or the index of the parts.
     *
     * @param string                        $host    e.g. "https://example.com"
     * @param callable(string, int): string $partUrl the address of a part from the name of the provider and the page
     *
     * @throws LogicException
     */
    public function build(string $host, callable $partUrl): string
    {
        $entries = [];
        $counts = [];
        $total = 0;
        foreach ($this->providersByName() as $name => $provider) {
            $counts[$name] = 0;
            foreach ($this->entries($provider) as $entry) {
                ++$counts[$name];
                // kept only while they can still fit into one file
                if (++$total <= $this->limit) {
                    $entries[] = $entry;
                }
            }
        }

        return $total <= $this->limit ? $this->urlSet($host, $entries) : $this->index($counts, $partUrl);
    }

    /**
     * A file of one provider, or null if there is no such file.
     *
     * @throws LogicException
     */
    public function buildPart(string $host, string $name, int $page): ?string
    {
        $provider = $this->providersByName()[$name] ?? null;
        if (null === $provider || $page < 1) {
            return null;
        }

        $from = ($page - 1) * $this->limit;
        $entries = [];
        $position = 0;
        foreach ($this->entries($provider) as $entry) {
            if ($position++ < $from) {
                continue;
            }
            $entries[] = $entry;
            if (count($entries) === $this->limit) {
                break;
            }
        }

        return [] === $entries ? null : $this->urlSet($host, $entries);
    }

    /**
     * Every language of an entry is a line of its own in the file.
     *
     * @return Generator<array{string, SitemapUrl, string}>
     */
    private function entries(SitemapProviderInterface $provider): Generator
    {
        foreach ($provider->getUrls() as $url) {
            foreach ($url->alternates as $locale => $location) {
                yield [$location, $url, (string) $locale];
            }
        }
    }

    /**
     * @throws LogicException when a name cannot be used
     *
     * @return array<string, SitemapProviderInterface>
     */
    private function providersByName(): array
    {
        $providers = [];
        foreach ($this->providers as $provider) {
            $name = $provider->getName();
            if (1 !== preg_match('/^[a-z0-9_]+$/', $name) || isset($providers[$name])) {
                throw new LogicException(sprintf('The sitemap provider name "%s" of %s is invalid or already taken.', $name, $provider::class));
            }
            $providers[$name] = $provider;
        }
        ksort($providers);

        return $providers;
    }

    /**
     * @param list<array{string, SitemapUrl, string}> $entries
     */
    private function urlSet(string $host, array $entries): string
    {
        $xml = $this->writer();
        $xml->startElement('urlset');
        $xml->writeAttribute('xmlns', self::NAMESPACE);
        $xml->writeAttribute('xmlns:xhtml', 'http://www.w3.org/1999/xhtml');

        foreach ($entries as [$location, $url, $locale]) {
            $xml->startElement('url');
            $xml->writeElement('loc', $this->absolute($host, $location));
            $lastModified = $url->getLastModified($locale);
            if (null !== $lastModified) {
                $xml->writeElement('lastmod', $lastModified->format('Y-m-d'));
            }
            if (count($url->alternates) > 1) {
                $alternates = $url->alternates;
                if (isset($alternates[$this->defaultLocale])) {
                    $alternates['x-default'] = $alternates[$this->defaultLocale];
                }
                foreach ($alternates as $language => $alternate) {
                    $xml->startElement('xhtml:link');
                    $xml->writeAttribute('rel', 'alternate');
                    $xml->writeAttribute('hreflang', str_replace('_', '-', (string) $language));
                    $xml->writeAttribute('href', $this->absolute($host, $alternate));
                    $xml->endElement();
                }
            }
            $xml->endElement();
        }
        $xml->endElement();

        return $xml->outputMemory();
    }

    /**
     * @param array<string, int>            $counts
     * @param callable(string, int): string $partUrl
     */
    private function index(array $counts, callable $partUrl): string
    {
        $xml = $this->writer();
        $xml->startElement('sitemapindex');
        $xml->writeAttribute('xmlns', self::NAMESPACE);
        foreach ($counts as $name => $count) {
            for ($page = 1; $page <= (int) ceil($count / $this->limit); ++$page) {
                $xml->startElement('sitemap');
                $xml->writeElement('loc', $partUrl($name, $page));
                $xml->endElement();
            }
        }
        $xml->endElement();

        return $xml->outputMemory();
    }

    private function absolute(string $host, string $url): string
    {
        return str_starts_with($url, '/') && !str_starts_with($url, '//') ? $host . $url : $url;
    }

    private function writer(): XMLWriter
    {
        $xml = new XMLWriter();
        $xml->openMemory();
        $xml->setIndent(true);
        $xml->setIndentString('    ');
        $xml->startDocument('1.0', 'UTF-8');

        return $xml;
    }
}

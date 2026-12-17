<?php

namespace Hgabka\SeoBundle\Sitemap;

use DateTimeInterface;
use InvalidArgumentException;

/**
 * One piece of content with its address in every language it has.
 */
final readonly class SitemapUrl
{
    /** @var array<string, string> locale => URL */
    public array $alternates;

    /**
     * @param array<string, string>                                   $alternates   locale => URL; a path starting with "/"
     *                                                                              gets the host of the site
     * @param null|array<string, DateTimeInterface>|DateTimeInterface $lastModified one for all, or locale => time
     *
     * @throws InvalidArgumentException without any address
     */
    public function __construct(array $alternates, private DateTimeInterface|array|null $lastModified = null)
    {
        if ([] === $alternates) {
            throw new InvalidArgumentException('A sitemap entry needs at least one URL.');
        }

        ksort($alternates);
        $this->alternates = $alternates;
    }

    public function getLastModified(string $locale): ?DateTimeInterface
    {
        return $this->lastModified instanceof DateTimeInterface ? $this->lastModified : $this->lastModified[$locale] ?? null;
    }
}

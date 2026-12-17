<?php

namespace Hgabka\SeoBundle\Sitemap;

/**
 * One kind of content of the sitemap (the CMS pages, the products, the categories). Every service implementing it
 * is picked up (autoconfiguration).
 */
interface SitemapProviderInterface
{
    /**
     * Unique, used in the file name of the sitemap: lowercase letters, digits and underscores.
     */
    public function getName(): string;

    /**
     * Only what really opens for an anonymous visitor, in a stable order. A generator keeps the memory low.
     *
     * @return iterable<SitemapUrl>
     */
    public function getUrls(): iterable;
}

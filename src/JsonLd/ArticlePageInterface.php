<?php

namespace Hgabka\SeoBundle\JsonLd;

use DateTimeInterface;

/**
 * A page that is an article (news, blog post): it gets an Article in the JSON-LD of the page.
 */
interface ArticlePageInterface
{
    public function getArticlePublishedAt(): ?DateTimeInterface;

    /** The person who wrote it; null: the organization of the site. */
    public function getArticleAuthor(): ?string;
}

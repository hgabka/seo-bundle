<?php

namespace Hgabka\SeoBundle\JsonLd;

use Symfony\Contracts\EventDispatcher\Event;

/**
 * Dispatched before the JSON-LD of a page is written: a listener can change the items of the graph or add its own.
 */
final class JsonLdEvent extends Event
{
    /**
     * @param array<string, array<string, mixed>> $graph items by name: "organization", "website", "breadcrumb",
     *                                                   "article"
     */
    public function __construct(
        public array $graph,
        public readonly ?object $page = null,
    ) {
    }
}

<?php

namespace Hgabka\SeoBundle\JsonLd;

use DateTimeInterface;
use Hgabka\NodeBundle\Entity\AbstractFolderPage;
use Hgabka\NodeBundle\Entity\NodeTranslation;
use Hgabka\NodeBundle\Helper\NodeManager;
use Hgabka\SeoBundle\Helper\SeoManager;
use Hgabka\UtilsBundle\Entity\EntityInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Contracts\EventDispatcher\EventDispatcherInterface;

/**
 * The schema.org graph of the current page: the organization and the website everywhere, the breadcrumb of a CMS page
 * and an article for the pages implementing ArticlePageInterface. Error and preview pages get nothing.
 */
class JsonLdBuilder
{
    /**
     * @param array{name: ?string, logo: ?string, same_as: list<string>} $organization
     */
    public function __construct(
        private readonly RequestStack $requestStack,
        private readonly EventDispatcherInterface $eventDispatcher,
        private readonly SeoManager $seoManager,
        private readonly string $websiteTitle,
        private readonly array $organization,
        private readonly ?NodeManager $nodeManager = null,
    ) {
    }

    /**
     * @return array<string, mixed> the whole document, empty if there is nothing to say
     */
    public function build(?object $page = null): array
    {
        $request = $this->requestStack->getMainRequest();
        if (null === $request || $request->attributes->has('exception') || $request->attributes->getBoolean('preview')) {
            return [];
        }

        $host = $request->getSchemeAndHttpHost();
        $home = $host . $request->getBaseUrl() . '/';
        $organization = array_filter([
            '@type' => 'Organization',
            '@id' => $home . '#organization',
            'name' => $this->organization['name'] ?? $this->websiteTitle,
            'url' => $home,
            'logo' => $this->absolute($host, $this->organization['logo']),
            'sameAs' => $this->organization['same_as'],
        ]);
        $graph = [
            'organization' => $organization,
            'website' => [
                '@type' => 'WebSite',
                '@id' => $home . '#website',
                'name' => $this->websiteTitle,
                'url' => $home,
                'publisher' => ['@id' => $organization['@id']],
            ],
        ];

        $translation = $this->translation($request);
        $breadcrumb = null === $translation ? [] : $this->breadcrumb($translation, $host);
        if (count($breadcrumb) > 1) {
            $graph['breadcrumb'] = ['@type' => 'BreadcrumbList', 'itemListElement' => $breadcrumb];
        }

        if ($page instanceof ArticlePageInterface) {
            $graph['article'] = $this->article($page, $translation, $request, $organization['@id']);
        }

        $event = new JsonLdEvent($graph, $page);
        $this->eventDispatcher->dispatch($event);

        return [] === $event->graph ? [] : ['@context' => 'https://schema.org', '@graph' => array_values($event->graph)];
    }

    private function translation(Request $request): ?NodeTranslation
    {
        $translation = ((array) $request->attributes->get('_route_params', []))['_nodeTranslation'] ?? null;

        return $translation instanceof NodeTranslation ? $translation : null;
    }

    /**
     * The published pages from the root of the tree to the current one (folders have no address).
     *
     * @return list<array<string, mixed>>
     */
    private function breadcrumb(NodeTranslation $current, string $host): array
    {
        $node = $current->getNode();
        if (null === $this->nodeManager || null === $node) {
            return [];
        }

        $items = [];
        foreach ([...$node->getParents() ?? [], $node] as $step) {
            $class = $step->getRefEntityName();
            if (null !== $class && is_a($class, AbstractFolderPage::class, true)) {
                continue;
            }

            $translation = $step === $node ? $current : $this->nodeManager->getNodeTranslationByNodeId((int) $step->getId(), (string) $current->getLang());
            if (null === $translation) {
                continue;
            }

            $items[] = [
                '@type' => 'ListItem',
                'position' => count($items) + 1,
                'name' => (string) $translation->getTitle(),
                'item' => $host . $this->nodeManager->getPathByNodeTranslation($translation),
            ];
        }

        return $items;
    }

    /**
     * @return array<string, mixed>
     */
    private function article(ArticlePageInterface $page, ?NodeTranslation $translation, Request $request, string $publisher): array
    {
        $seo = $page instanceof EntityInterface ? $this->seoManager->getSeoFor($page) : null;
        $headline = $seo?->getMetaTitle() ?: $translation?->getTitle();
        $image = $seo?->getOgImage()?->getUrl();
        $author = $page->getArticleAuthor();

        return array_filter([
            '@type' => 'Article',
            'headline' => $headline,
            'description' => $seo?->getMetaDescription(),
            'image' => $this->absolute($request->getSchemeAndHttpHost(), $image),
            'datePublished' => $page->getArticlePublishedAt()?->format(DateTimeInterface::ATOM),
            'dateModified' => $translation?->getUpdated()?->format(DateTimeInterface::ATOM),
            'author' => null === $author ? ['@id' => $publisher] : ['@type' => 'Person', 'name' => $author],
            'publisher' => ['@id' => $publisher],
            'mainEntityOfPage' => $request->getSchemeAndHttpHost() . $request->getBaseUrl() . $request->getPathInfo(),
        ]);
    }

    private function absolute(string $host, ?string $url): ?string
    {
        if (null === $url || '' === $url) {
            return null;
        }

        return str_starts_with($url, '/') && !str_starts_with($url, '//') ? $host . $url : $url;
    }
}

<?php

namespace Hgabka\SeoBundle\Tests\JsonLd;

use DateTimeImmutable;
use DateTimeInterface;
use Hgabka\NodeBundle\Entity\Node;
use Hgabka\NodeBundle\Entity\NodeTranslation;
use Hgabka\NodeBundle\Helper\NodeManager;
use Hgabka\SeoBundle\Helper\SeoManager;
use Hgabka\SeoBundle\JsonLd\ArticlePageInterface;
use Hgabka\SeoBundle\JsonLd\JsonLdBuilder;
use Hgabka\SeoBundle\JsonLd\JsonLdEvent;
use Hgabka\SeoBundle\Twig\JsonLdTwigExtension;
use PHPUnit\Framework\TestCase;
use Symfony\Component\EventDispatcher\EventDispatcher;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;

/**
 * @coversNothing
 */
class JsonLdBuilderTest extends TestCase
{
    public function testTheOrganizationAndTheWebsiteAreEverywhere(): void
    {
        $graph = $this->builder(Request::create('https://example.com/contact'))->build()['@graph'];

        $this->assertSame(['Organization', 'WebSite'], array_column($graph, '@type'));
        $this->assertSame('My site', $graph[0]['name']);
        $this->assertSame('https://example.com/logo.png', $graph[0]['logo']);
        $this->assertSame('https://example.com/#organization', $graph[1]['publisher']['@id']);
    }

    public function testTheBreadcrumbOfACmsPageAndItsArticle(): void
    {
        $root = $this->node(1, null);
        $node = $this->node(2, $root);
        $translations = [1 => $this->translation($root, 'Home'), 2 => $this->translation($node, 'News')];

        $nodeManager = $this->createStub(NodeManager::class);
        $nodeManager->method('getNodeTranslationByNodeId')->willReturnCallback(static fn (int $id): ?NodeTranslation => $translations[$id]);
        $nodeManager->method('getPathByNodeTranslation')->willReturnCallback(static fn (NodeTranslation $t): string => 'Home' === $t->getTitle() ? '/' : '/news');

        $request = Request::create('https://example.com/news');
        $request->attributes->set('_route_params', ['_nodeTranslation' => $translations[2]]);

        $article = new class implements ArticlePageInterface {
            public function getArticlePublishedAt(): ?DateTimeInterface
            {
                return new DateTimeImmutable('2026-01-02 03:04:05 UTC');
            }

            public function getArticleAuthor(): ?string
            {
                return 'Jane';
            }
        };

        $graph = $this->builder($request, $nodeManager)->build($article)['@graph'];

        $this->assertSame(['Home', 'News'], array_column($graph[2]['itemListElement'], 'name'));
        $this->assertSame('https://example.com/news', $graph[2]['itemListElement'][1]['item']);
        $this->assertSame('News', $graph[3]['headline']);
        $this->assertSame('2026-01-02T03:04:05+00:00', $graph[3]['datePublished']);
        $this->assertSame('Jane', $graph[3]['author']['name']);
    }

    public function testAListenerCanAddAnItemAndNothingClosesTheScript(): void
    {
        $dispatcher = new EventDispatcher();
        $dispatcher->addListener(JsonLdEvent::class, static function (JsonLdEvent $event): void {
            $event->graph['product'] = ['@type' => 'Product', 'name' => '</script><b>'];
        });

        $html = new JsonLdTwigExtension($this->builder(Request::create('https://example.com/x'), null, $dispatcher))->render();

        $this->assertStringContainsString('"Product"', $html);
        $this->assertSame(1, substr_count($html, '</script>'));
    }

    public function testErrorAndPreviewPagesGetNothing(): void
    {
        $preview = Request::create('https://example.com/preview/x');
        $preview->attributes->set('preview', true);

        $this->assertSame([], $this->builder($preview)->build());
        $this->assertSame('', new JsonLdTwigExtension($this->builder(null))->render());
    }

    private function node(int $id, ?Node $parent): Node
    {
        $node = $this->createStub(Node::class);
        $node->method('getId')->willReturn($id);
        $node->method('getParents')->willReturn(null === $parent ? [] : [$parent]);

        return $node;
    }

    private function translation(Node $node, string $title): NodeTranslation
    {
        $translation = $this->createStub(NodeTranslation::class);
        $translation->method('getNode')->willReturn($node);
        $translation->method('getLang')->willReturn('en');
        $translation->method('getTitle')->willReturn($title);

        return $translation;
    }

    private function builder(?Request $request, ?NodeManager $nodeManager = null, ?EventDispatcher $dispatcher = null): JsonLdBuilder
    {
        $stack = new RequestStack();
        if (null !== $request) {
            $stack->push($request);
        }

        return new JsonLdBuilder(
            $stack,
            $dispatcher ?? new EventDispatcher(),
            $this->createStub(SeoManager::class),
            'My site',
            ['name' => null, 'logo' => '/logo.png', 'same_as' => []],
            $nodeManager,
        );
    }
}

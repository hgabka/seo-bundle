<?php

namespace Hgabka\SeoBundle\Tests\Twig;

use Hgabka\NodeBundle\Entity\Node;
use Hgabka\NodeBundle\Entity\NodeTranslation;
use Hgabka\NodeBundle\Helper\NodeManager;
use Hgabka\SeoBundle\Twig\SeoLinksTwigExtension;
use Hgabka\UtilsBundle\Helper\HgabkaUtils;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Routing\Generator\UrlGenerator;
use Symfony\Component\Routing\RequestContext;
use Symfony\Component\Routing\Route;
use Symfony\Component\Routing\RouteCollection;
use Twig\Environment;
use Twig\Loader\FilesystemLoader;

/**
 * @coversNothing
 */
class SeoLinksTwigExtensionTest extends TestCase
{
    public function testAnAppRouteWithTheLanguageInItsPath(): void
    {
        $links = $this->extension($this->request('https://example.com/hu/projects?utm_source=x', 'projects', ['_locale' => 'hu']))->getLinks();

        $this->assertSame('https://example.com/hu/projects', $links['canonical']);
        $this->assertSame(['hu' => 'https://example.com/hu/projects', 'en-GB' => 'https://example.com/en_GB/projects'], $links['alternates']);
        $this->assertSame('https://example.com/hu/projects', $links['xDefault']);
    }

    public function testARouteWithoutLanguageHasNoAlternates(): void
    {
        $links = $this->extension($this->request('https://example.com/contact', 'contact'))->getLinks();

        $this->assertSame('https://example.com/contact', $links['canonical']);
        $this->assertSame([], $links['alternates']);
        $this->assertNull($links['xDefault']);
    }

    public function testACmsPageFollowsItsTranslations(): void
    {
        $links = $this->pageLinks(['hu' => '/projektek', 'en_GB' => '/en_GB/projects']);

        $this->assertSame(['hu' => 'https://example.com/projektek', 'en-GB' => 'https://example.com/en_GB/projects'], $links['alternates']);
        $this->assertSame('https://example.com/projektek', $links['xDefault']);
    }

    public function testACmsPageInOneLanguageHasNoAlternates(): void
    {
        $links = $this->pageLinks(['hu' => '/projektek']);

        $this->assertSame('https://example.com/projektek', $links['canonical']);
        $this->assertSame([], $links['alternates']);
    }

    public function testErrorPreviewAndMissingRequestGetNothing(): void
    {
        $error = $this->request('https://example.com/x', null);
        $error->attributes->set('exception', new RuntimeException());
        $preview = $this->request('https://example.com/preview/x', 'contact');
        $preview->attributes->set('preview', true);

        foreach ([$error, $preview, null] as $request) {
            $this->assertNull($this->extension($request)->getLinks()['canonical']);
        }
    }

    public function testRendering(): void
    {
        $loader = new FilesystemLoader();
        $loader->addPath(__DIR__ . '/../../src/Resources/views', 'HgabkaSeo');

        $html = $this->extension($this->request('https://example.com/hu/projects', 'projects', ['_locale' => 'hu']))->render(new Environment($loader));

        $this->assertStringContainsString('<link rel="canonical" href="https://example.com/hu/projects">', $html);
        $this->assertStringContainsString('<link rel="alternate" hreflang="en-GB" href="https://example.com/en_GB/projects">', $html);
        $this->assertStringContainsString('<link rel="alternate" hreflang="x-default" href="https://example.com/hu/projects">', $html);
    }

    /**
     * @param array<string, string> $paths locale => path of the published translation
     *
     * @return array{canonical: ?string, alternates: array<string, string>, xDefault: ?string}
     */
    private function pageLinks(array $paths): array
    {
        $node = $this->createStub(Node::class);
        $node->method('getId')->willReturn(5);
        $translations = [];
        foreach ($paths as $locale => $path) {
            $translation = $this->createStub(NodeTranslation::class);
            $translation->method('getNode')->willReturn($node);
            $translation->method('getLang')->willReturn($locale);
            $translations[$locale] = $translation;
        }

        $nodeManager = $this->createStub(NodeManager::class);
        $nodeManager->method('getNodeTranslationByNodeId')->willReturnCallback(static fn (int $id, string $lang): ?NodeTranslation => $translations[$lang] ?? null);
        $nodeManager->method('getPathByNodeTranslation')->willReturnCallback(static fn (NodeTranslation $translation): string => $paths[$translation->getLang()]);

        $request = $this->request('https://example.com/projektek', '_slug', ['_nodeTranslation' => $translations['hu']]);

        return $this->extension($request, $nodeManager)->getLinks();
    }

    /**
     * @param array<string, mixed> $parameters
     */
    private function request(string $url, ?string $route, array $parameters = []): Request
    {
        $request = Request::create($url);
        $request->attributes->add(['_route' => $route, '_route_params' => $parameters]);

        return $request;
    }

    private function extension(?Request $request, ?NodeManager $nodeManager = null): SeoLinksTwigExtension
    {
        $stack = new RequestStack();
        if (null !== $request) {
            $stack->push($request);
        }

        $routes = new RouteCollection();
        $routes->add('projects', new Route('/{_locale}/projects'));
        $routes->add('contact', new Route('/contact'));

        $utils = $this->createStub(HgabkaUtils::class);
        $utils->method('getAvailableLocales')->willReturn(['hu', 'en_GB']);
        $utils->method('getDefaultLocale')->willReturn('hu');

        return new SeoLinksTwigExtension($stack, new UrlGenerator($routes, new RequestContext()), $utils, $nodeManager);
    }
}

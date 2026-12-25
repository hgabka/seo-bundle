<?php

namespace Hgabka\SeoBundle\Twig;

use Hgabka\NodeBundle\Entity\NodeTranslation;
use Hgabka\NodeBundle\Helper\NodeManager;
use Hgabka\UtilsBundle\Helper\HgabkaUtils;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Routing\Exception\ExceptionInterface;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Twig\Environment;
use Twig\Error\LoaderError;
use Twig\Error\RuntimeError;
use Twig\Error\SyntaxError;
use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;

use const PHP_URL_QUERY;

/**
 * The data and the tags of <link rel="canonical"> and <link rel="alternate" hreflang> of the current page.
 *
 * The canonical URL is the requested one without the query string; the alternates are the same page in every language
 * it exists in (only when there are at least two), plus an x-default pointing to the default language. Error and
 * preview pages get nothing: their URL must not become a canonical.
 */
class SeoLinksTwigExtension extends AbstractExtension
{
    public function __construct(
        private readonly RequestStack $requestStack,
        private readonly UrlGeneratorInterface $urlGenerator,
        private readonly HgabkaUtils $hgabkaUtils,
        private readonly ?NodeManager $nodeManager = null,
    ) {
    }

    public function getFunctions(): array
    {
        return [
            new TwigFunction('get_seo_links', $this->getLinks(...)),
            new TwigFunction('render_seo_links', $this->render(...), ['is_safe' => ['html'], 'needs_environment' => true]),
        ];
    }

    /**
     * @throws LoaderError
     * @throws RuntimeError
     * @throws SyntaxError
     */
    public function render(Environment $environment, string $template = '@HgabkaSeo/SeoTwigExtension/links.html.twig'): string
    {
        return $environment->render($template, $this->getLinks());
    }

    /**
     * @return array{canonical: ?string, alternates: array<string, string>, xDefault: ?string} alternates: hreflang => URL
     */
    public function getLinks(): array
    {
        $request = $this->requestStack->getMainRequest();

        if (null === $request || $request->attributes->has('exception') || $request->attributes->getBoolean('preview')) {
            return ['canonical' => null, 'alternates' => [], 'xDefault' => null];
        }

        $host = $request->getSchemeAndHttpHost();
        $alternates = [];
        foreach ($this->hgabkaUtils->getAvailableLocales() as $locale) {
            $path = $this->getPath($request, $locale);
            if (null !== $path) {
                $alternates[str_replace('_', '-', $locale)] = $host . $path;
            }
        }

        if (count($alternates) < 2) {
            $alternates = [];
        }

        return [
            'canonical' => $host . $request->getBaseUrl() . $request->getPathInfo(),
            'alternates' => $alternates,
            'xDefault' => $alternates[str_replace('_', '-', $this->hgabkaUtils->getDefaultLocale())] ?? null,
        ];
    }

    /**
     * The path of the current page in a language, null if it has none.
     */
    private function getPath(Request $request, string $locale): ?string
    {
        $route = $request->attributes->get('_route');
        $parameters = (array) $request->attributes->get('_route_params', []);
        $nodeTranslation = $parameters['_nodeTranslation'] ?? null;

        // a page of the CMS: its translation may have a completely different slug
        if (null !== $this->nodeManager && $nodeTranslation instanceof NodeTranslation) {
            $translation = $this->nodeManager->getNodeTranslationByNodeId((int) $nodeTranslation->getNode()?->getId(), $locale);
            $path = null === $translation ? '' : $this->nodeManager->getPathByNodeTranslation($translation);

            return '' === $path ? null : $path;
        }

        if (null === $route) {
            return null;
        }

        try {
            $path = $this->urlGenerator->generate($route, ['_locale' => $locale] + $parameters);
        } catch (ExceptionInterface) {
            return null;
        }

        // a route without a language in its path: the locale lands in the query string, that is not another page
        parse_str((string) parse_url($path, PHP_URL_QUERY), $query);

        return isset($query['_locale']) ? null : $path;
    }
}

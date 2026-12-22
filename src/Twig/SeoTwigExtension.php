<?php

namespace Hgabka\SeoBundle\Twig;

use Doctrine\ORM\EntityManager;
use Doctrine\ORM\NonUniqueResultException;
use Hgabka\NodeBundle\Entity\AbstractPage;
use Hgabka\SeoBundle\Helper\SeoManager;
use Hgabka\UtilsBundle\Entity\EntityInterface;
use Symfony\Component\DependencyInjection\Exception\ServiceCircularReferenceException;
use Symfony\Component\DependencyInjection\Exception\ServiceNotFoundException;
use Symfony\Component\PropertyAccess\Exception\AccessException;
use Symfony\Component\PropertyAccess\Exception\InvalidArgumentException;
use Symfony\Component\PropertyAccess\Exception\UnexpectedTypeException;
use Twig\Environment;
use Twig\Error\LoaderError;
use Twig\Error\RuntimeError;
use Twig\Error\SyntaxError;
use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;

/**
 * Twig extensions for Seo.
 */
class SeoTwigExtension extends AbstractExtension
{
    public function __construct(protected EntityManager $em, protected SeoManager $seoManager)
    {
    }

    /**
     * Returns a list of functions to add to the existing list.
     *
     * @return list<TwigFunction> An array of functions
     */
    public function getFunctions(): array
    {
        return [
            new TwigFunction('render_seo_metadata_for', $this->renderSeoMetadataFor(...), ['is_safe' => ['html'], 'needs_environment' => true]),
            new TwigFunction('render_general_seo_metadata', $this->renderGeneralSeoMetadata(...), ['is_safe' => ['html'], 'needs_environment' => true]),
            new TwigFunction('get_seo_for', $this->seoManager->getSeoFor(...)),
            new TwigFunction('get_title', $this->getTitle(...)),
            new TwigFunction('get_title_for', $this->getTitleFor(...)),
            new TwigFunction('get_title_for_page_or_default', $this->getTitleForPageOrDefault(...)),
            new TwigFunction('get_absolute_url', $this->getAbsoluteUrl(...)),
            new TwigFunction('get_image_dimensions', $this->getImageDimensions(...)),
        ];
    }

    /**
     * Validates the $url value as URL (according to » http://www.faqs.org/rfcs/rfc2396), optionally with required components.
     * It will just return the url if it's valid. If it starts with '/', the $host will be prepended.
     */
    public function getAbsoluteUrl(string $url, ?string $host = null): string|false
    {
        return $this->seoManager->getAbsoluteUrl($url, $host);
    }

    /**
     * @param mixed $currentNode The current node
     *
     * @throws LoaderError
     * @throws RuntimeError
     * @throws SyntaxError
     * @throws AccessException
     * @throws InvalidArgumentException
     * @throws UnexpectedTypeException
     * @throws NonUniqueResultException
     */
    public function renderSeoMetadataFor(Environment $environment, EntityInterface $entity, $currentNode = null, string $template = '@HgabkaSeo/SeoTwigExtension/metadata.html.twig'): string
    {
        $seo = $this->seoManager->getSeoFor($entity);
        $template = $environment->load($template);

        return $template->render(
            [
                'seo' => $seo,
                'entity' => $entity,
                'currentNode' => $currentNode,
            ],
        );
    }

    /**
     * @throws LoaderError
     * @throws RuntimeError
     * @throws SyntaxError
     * @throws NonUniqueResultException
     */
    public function renderGeneralSeoMetadata(Environment $environment, string $template = '@HgabkaSeo/SeoTwigExtension/metadata.html.twig'): string
    {
        $seo = $this->seoManager->getGeneralSeo();
        $template = $environment->load($template);

        return $template->render(
            [
                'seo' => $seo,
                'currentNode' => null,
            ],
        );
    }

    /**
     * @throws ServiceCircularReferenceException
     * @throws ServiceNotFoundException
     *
     * @return null|array{width: int, height: int}
     */
    public function getImageDimensions(string $src): ?array
    {
        return $this->seoManager->getImageDimensions($src);
    }

    /**
     * The first value that is not null or empty will be returned.
     *
     * @param AbstractPage $entity the entity for which you want the page title
     *
     * @throws AccessException
     * @throws InvalidArgumentException
     * @throws NonUniqueResultException
     * @throws UnexpectedTypeException
     *
     * @return string The page title. Will look in the SEO meta first, then the NodeTranslation, then the page.
     */
    public function getTitleFor(AbstractPage $entity): string
    {
        return $this->seoManager->getTitleFor($entity);
    }

    /**
     * The first value that is not null or empty will be returned.
     *
     * @throws AccessException
     * @throws InvalidArgumentException
     * @throws NonUniqueResultException
     * @throws UnexpectedTypeException
     *
     * @return string The page title. Will look in the SEO meta first, then the NodeTranslation, then the page.
     */
    public function getTitle(): string
    {
        return $this->seoManager->getTitle();
    }

    /**
     * @param null|string $default if given we'll return this text if no SEO title was found
     *
     * @throws AccessException
     * @throws InvalidArgumentException
     * @throws NonUniqueResultException
     * @throws UnexpectedTypeException
     */
    public function getTitleForPageOrDefault(?AbstractPage $entity = null, ?string $default = null): ?string
    {
        return $this->seoManager->getTitleForPageOrDefault($entity, $default);
    }
}

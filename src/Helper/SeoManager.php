<?php

namespace Hgabka\SeoBundle\Helper;

use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\NonUniqueResultException;
use Hgabka\NodeBundle\Entity\AbstractPage;
use Hgabka\SeoBundle\Entity\Seo;
use Hgabka\UtilsBundle\Entity\EntityInterface;
use Hgabka\UtilsBundle\Helper\HgabkaUtils;
use Symfony\Component\DependencyInjection\Exception\ServiceCircularReferenceException;
use Symfony\Component\DependencyInjection\Exception\ServiceNotFoundException;
use Symfony\Component\PropertyAccess\Exception\AccessException;
use Symfony\Component\PropertyAccess\Exception\InvalidArgumentException;
use Symfony\Component\PropertyAccess\Exception\UnexpectedTypeException;
use Symfony\Component\PropertyAccess\PropertyAccess;

use function array_key_exists;
use function filter_var;
use function getimagesize;
use function is_file;
use function rtrim;
use function str_replace;
use function str_starts_with;

use const FILTER_VALIDATE_URL;

class SeoManager
{
    protected HgabkaUtils $hgabkaUtils;

    /**
     * Website title defined in your parameters.
     */
    private string $websiteTitle;

    /**
     * Project dir
     */
    private string $projectDir;

    /**
     * Saves querying the db multiple times, if you happen to use any of the defined
     * functions more than once in your templates.
     */
    /** @var array<string, mixed> */
    private array $seoCache = [];

    /**
     * SeoManager constructor.
     */
    public function __construct(
        protected EntityManagerInterface $manager,
        HgabkaUtils $utils,
        string $websiteTitle,
        string $projectDir,
    ) {
        $this->hgabkaUtils = $utils;
        $this->websiteTitle = $websiteTitle;
        $this->projectDir = $projectDir;
    }

    /**
     * @throws AccessException
     * @throws InvalidArgumentException
     * @throws UnexpectedTypeException
     * @throws NonUniqueResultException
     */
    public function getSeoFor(EntityInterface $entity): Seo
    {
        $key = md5($entity::class . $entity->getId());

        if (!array_key_exists($key, $this->seoCache)) {
            $seo = $this->manager->getRepository(Seo::class)->findOrCreateFor($entity);
            $general = $this->getGeneralSeo();

            if (!empty($general)) {
                $this->mergeSeo($seo, $general);
            }

            $this->seoCache[$key] = $seo;
        }

        return $this->seoCache[$key];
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
        $arr = [];

        $arr[] = $this->getSeoTitle($entity);

        $arr[] = $entity->getTitle();

        return $this->getPreferredValue($arr);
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
        $arr = [];

        $arr[] = $this->getSeoTitle();

        return $this->getPreferredValue($arr);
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
        if (null === $entity) {
            return $default;
        }

        $arr = [];

        $arr[] = $this->getSeoTitle($entity);

        $arr[] = $default;

        $arr[] = $entity->getTitle();

        return $this->getPreferredValue($arr);
    }

    /**
     * @throws NonUniqueResultException
     */
    public function getGeneralSeo(): ?Seo
    {
        return $this->manager->getRepository(Seo::class)->findGeneral();
    }

    /**
     * Validates the $url value as URL (according to » http://www.faqs.org/rfcs/rfc2396), optionally with required components.
     * It will just return the url if it's valid. If it starts with '/', the $host will be prepended.
     *
     * @return false|string
     */
    public function getAbsoluteUrl(string $url, ?string $host = null): string|false
    {
        if (false !== filter_var($url, FILTER_VALIDATE_URL)) {
            // The url is valid
            return $url;
        }
        // Prepend with $host if $url starts with "/"
        if (str_starts_with($url, '/')) {
            return rtrim((string) $host, '/') . $url;
        }

        return false;
    }

    /**
     * @throws ServiceCircularReferenceException
     * @throws ServiceNotFoundException
     *
     * @return null|array{width: int, height: int}
     */
    public function getImageDimensions(string $src): ?array
    {
        // Same-host URLs are always expected to resolve to a local file (they come from asset()).
        // If the file is missing on disk (e.g. the source media is gone), never fall through to
        // getimagesize() with the original URL: that would issue a synchronous HTTP request back
        // into this very application, which can exhaust the webserver's worker pool under load.
        if (str_starts_with($src, $this->hgabkaUtils->getSchemeAndHttpHost())) {
            $file = str_replace($this->hgabkaUtils->getSchemeAndHttpHost(), $this->projectDir . '/public', $src);
            if (!is_file($file)) {
                return null;
            }
            $src = $file;
        }

        $dimensions = @getimagesize($src);

        if (false === $dimensions) {
            return null;
        }

        return ['width' => $dimensions[0], 'height' => $dimensions[1]];
    }

    /**
     * @param array<mixed> $values
     */
    protected function getPreferredValue(array $values): string
    {
        foreach ($values as $v) {
            if (!empty($v)) {
                return $v;
            }
        }

        return '';
    }

    /**
     * @throws AccessException
     * @throws InvalidArgumentException
     * @throws UnexpectedTypeException
     */
    protected function mergeSeo(Seo $seo1, Seo $seo2): Seo
    {
        $properties = $this->manager->getClassMetadata(Seo::class)->getFieldNames();
        $propertyAccessor = PropertyAccess::createPropertyAccessor();

        foreach ($properties as $property) {
            if ('id' === $property) {
                continue;
            }

            $seo1Value = $propertyAccessor->getValue($seo1, $property);
            $seo2Value = $propertyAccessor->getValue($seo2, $property);
            if (!empty($seo1Value) || empty($seo2Value)) {
                continue;
            }

            $propertyAccessor->setValue($seo1, $property, $seo2Value);
        }

        $image1 = $seo1->getOgImage();
        $image2 = $seo2->getOgImage();

        if (empty($image1) && !empty($image2)) {
            $seo1->setOgImage($image2);
        }

        $image1 = $seo1->getTwitterImage();
        $image2 = $seo2->getTwitterImage();

        if (empty($image1) && !empty($image2)) {
            $seo1->setTwitterImage($image2);
        }

        return $seo1;
    }

    /**
     * @throws AccessException
     * @throws InvalidArgumentException
     * @throws NonUniqueResultException
     * @throws UnexpectedTypeException
     */
    private function getSeoTitle(?AbstractPage $entity = null): ?string
    {
        $seo = $entity ? $this->getSeoFor($entity) : $this->getGeneralSeo();
        if (null !== $seo) {
            $title = $seo->getMetaTitle();
            if (!empty($title)) {
                return str_replace('%websitetitle%', $this->websiteTitle, $title);
            }
        }

        return null;
    }
}

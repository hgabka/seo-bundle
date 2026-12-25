<?php

namespace Hgabka\SeoBundle\DependencyInjection;

use Exception;
use Hgabka\SeoBundle\Sitemap\CmsSitemapProvider;
use Hgabka\SeoBundle\Sitemap\SitemapProviderInterface;
use RuntimeException;
use Symfony\Component\Config\FileLocator;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Exception\BadMethodCallException;
use Symfony\Component\DependencyInjection\Extension\Extension;
use Symfony\Component\DependencyInjection\Extension\PrependExtensionInterface;
use Symfony\Component\DependencyInjection\Loader;
use Symfony\Component\Yaml\Yaml;

/**
 * This is the class that loads and manages your bundle configuration.
 *
 * To learn more see {@link http://symfony.com/doc/current/cookbook/bundles/extension.html}
 */
class HgabkaSeoExtension extends Extension implements PrependExtensionInterface
{
    /**
     * {@inheritdoc}
     *
     * @throws Exception
     */
    public function load(array $configs, ContainerBuilder $container): void
    {
        $configuration = new Configuration();
        $config = $this->processConfiguration($configuration, $configs);
        $container->setParameter('hgabka_seo.json_ld.organization', $config['json_ld']['organization']);

        $loader = new Loader\YamlFileLoader($container, new FileLocator(__DIR__ . '/../Resources/config'));
        $loader->load('services.yaml');
        $loader->load('parameters.yaml');

        $container->registerForAutoconfiguration(SitemapProviderInterface::class)->addTag('hgabka_seo.sitemap_provider');

        // the pages of the CMS, if there is one
        $bundles = $container->hasParameter('kernel.bundles') ? (array) $container->getParameter('kernel.bundles') : [];
        if (isset($bundles['HgabkaNodeBundle'])) {
            $container->register(CmsSitemapProvider::class)
                ->setAutowired(true)
                ->addTag('hgabka_seo.sitemap_provider');
        }
    }

    /**
     * @throws RuntimeException       when the bundled imagine filter configuration cannot be read
     * @throws BadMethodCallException
     */
    public function prepend(ContainerBuilder $container): void
    {
        $filtersFile = __DIR__ . '/../Resources/config/imagine_filters.yaml';
        $filtersYaml = file_get_contents($filtersFile);
        if (false === $filtersYaml) {
            throw new RuntimeException(sprintf('The imagine filter configuration "%s" cannot be read.', $filtersFile));
        }
        $liipConfig = Yaml::parse($filtersYaml);
        $container->prependExtensionConfig('liip_imagine', $liipConfig['liip_imagine']);

        $configs = $container->getExtensionConfig($this->getAlias());
        $this->processConfiguration(new Configuration(), $configs);
    }
}

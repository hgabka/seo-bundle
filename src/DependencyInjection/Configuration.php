<?php

namespace Hgabka\SeoBundle\DependencyInjection;

use Symfony\Component\Config\Definition\Builder\TreeBuilder;
use Symfony\Component\Config\Definition\ConfigurationInterface;

/**
 * This is the class that validates and merges configuration from your app/config files.
 *
 * To learn more see {@link http://symfony.com/doc/current/cookbook/bundles/extension.html#cookbook-bundles-extension-config-class}
 */
readonly class Configuration implements ConfigurationInterface
{
    /**
     * {@inheritdoc}
     */
    public function getConfigTreeBuilder(): TreeBuilder
    {
        $treeBuilder = new TreeBuilder('hgabka_seo');
        $treeBuilder->getRootNode()
            ->children()
                ->arrayNode('json_ld')
                    ->addDefaultsIfNotSet()
                    ->children()
                        ->arrayNode('organization')
                            ->info('The organization of render_json_ld()')
                            ->addDefaultsIfNotSet()
                            ->children()
                                ->scalarNode('name')->info('null: the websitetitle parameter')->defaultNull()->end()
                                ->scalarNode('logo')->info('URL or path of the logo')->defaultNull()->end()
                                ->arrayNode('same_as')->info('Profiles of the organization elsewhere')->scalarPrototype()->end()->end()
                            ->end()
                        ->end()
                    ->end()
                ->end()
            ->end()
        ;

        return $treeBuilder;
    }
}

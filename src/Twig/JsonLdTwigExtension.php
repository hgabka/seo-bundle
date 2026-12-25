<?php

namespace Hgabka\SeoBundle\Twig;

use Hgabka\SeoBundle\JsonLd\JsonLdBuilder;
use JsonException;
use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;

use const JSON_HEX_AMP;
use const JSON_HEX_TAG;
use const JSON_THROW_ON_ERROR;
use const JSON_UNESCAPED_SLASHES;
use const JSON_UNESCAPED_UNICODE;

class JsonLdTwigExtension extends AbstractExtension
{
    public function __construct(private readonly JsonLdBuilder $builder)
    {
    }

    public function getFunctions(): array
    {
        return [
            new TwigFunction('render_json_ld', $this->render(...), ['is_safe' => ['html']]),
        ];
    }

    /**
     * @throws JsonException
     */
    public function render(?object $page = null): string
    {
        $data = $this->builder->build($page);
        if ([] === $data) {
            return '';
        }

        // the texts come from editors: "<" and "&" are escaped, so nothing can close the script tag
        return '<script type="application/ld+json">' . json_encode($data, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR) . '</script>';
    }
}

<?php

namespace Hgabka\SeoBundle\Twig;

use Hgabka\SeoBundle\Helper\Order;
use Hgabka\SeoBundle\Helper\OrderConverter;
use Hgabka\SeoBundle\Helper\OrderPreparer;
use Twig\Environment;
use Twig\Error\LoaderError;
use Twig\Error\RuntimeError;
use Twig\Error\SyntaxError;
use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;

/**
 * Twig extensions for Google Analytics.
 */
class GoogleAnalyticsTwigExtension extends AbstractExtension
{
    protected string $accountVarName = 'account_id';

    protected ?string $accountId = null;

    protected ?OrderPreparer $orderPreparer = null;

    protected ?OrderConverter $orderConverter = null;

    /**
     * Returns a list of functions to add to the existing list.
     *
     * @return list<TwigFunction> An array of functions
     */
    public function getFunctions(): array
    {
        return [
            new TwigFunction(
                'google_analytics_initialize',
                $this->renderInitialize(...),
                ['is_safe' => ['html'], 'needs_environment' => true]
            ),
            new TwigFunction(
                'google_analytics_track_order',
                $this->renderECommerceTracking(...),
                ['is_safe' => ['html'], 'needs_environment' => true]
            ),
        ];
    }

    /**
     * @param string $id the Google Analytics Account ID
     */
    public function setAccountID(?string $id): void
    {
        $this->accountId = $id;
    }

    public function setOrderPreparer(?OrderPreparer $preparer): void
    {
        $this->orderPreparer = $preparer;
    }

    public function setOrderConverter(?OrderConverter $converter): void
    {
        $this->orderConverter = $converter;
    }

    /**
     * Renders the default Google Analytics JavaScript.
     *
     * If the options are not set it'll try and load the account ID from your parameters (google.analytics.account_id)
     *
     * @param null|array<string, mixed> $options Example: {account_id: 'UA-XXXXX-Y'}
     *
     * @throws RuntimeError when the Google Analytics ID is nowhere to be found
     * @throws LoaderError
     * @throws SyntaxError
     *
     * @return string the HTML rendered
     */
    public function renderInitialize(Environment $environment, ?array $options = null): string
    {
        if (null === $options) {
            $options = [];
        }

        $defaults = [];

        $this->setOptionIfNotSet($defaults, $this->accountVarName, $this->accountId);

        // Things set in $options will override things set in $defaults.
        $options = array_merge($defaults, $options);

        if (!$this->isOptionSet($options, $this->accountVarName)) {
            throw new RuntimeError("The google_analytics_initialize function depends on a Google Analytics account ID. You can either pass this along in the initialize_google_analytics function ($this->accountVarName), provide a variable under 'parameters.google.analytics.account_id'.");
        }

        $template = $environment->load('@HgabkaSeo/GoogleAnalyticsTwigExtension/init.html.twig');

        return $template->render($options);
    }

    /**
     * @throws LoaderError
     * @throws RuntimeError
     * @throws SyntaxError
     *
     * @return string the HTML rendered
     */
    public function renderECommerceTracking(Environment $environment, Order $order): string
    {
        $order = $this->orderPreparer->prepare($order);
        $options = $this->orderConverter->convert($order);
        $template = $environment->load(
            '@HgabkaSeo/GoogleAnalyticsTwigExtension/ecommerce_tracking.html.twig'
        );

        return $template->render($options);
    }

    /**
     * Prefer the given option if already set. Otherwise set the value given.
     *
     * @param array<string, mixed> &$arr   This is modified in place
     * @param string               $option the key in the $arr array
     * @param null|string          $value  the new value if the option wasn't set already
     */
    private function setOptionIfNotSet(array &$arr, string $option, ?string $value): void
    {
        if (!$this->isOptionSet($arr, $option)) {
            $arr[$option] = $value;
        }
    }

    /**
     * Check if an option is set.
     *
     * @param array<string, mixed> $arr    the array to check
     * @param string               $option the key in the $arr array
     */
    private function isOptionSet(array $arr, string $option): bool
    {
        return !empty($arr[$option]);
    }
}

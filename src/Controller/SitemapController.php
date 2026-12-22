<?php

namespace Hgabka\SeoBundle\Controller;

use Hgabka\SeoBundle\Sitemap\SitemapBuilder;
use InvalidArgumentException;
use LogicException;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\EventListener\AbstractSessionListener;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

final readonly class SitemapController
{
    public function __construct(
        private SitemapBuilder $builder,
        private UrlGeneratorInterface $urlGenerator,
    ) {
    }

    /**
     * @throws InvalidArgumentException
     * @throws LogicException
     */
    public function index(Request $request): Response
    {
        return $this->respond($request, $this->builder->build(
            $request->getSchemeAndHttpHost(),
            fn (string $name, int $page): string => $this->urlGenerator->generate('hgabka_seo_sitemap_part', ['name' => $name, 'page' => $page], UrlGeneratorInterface::ABSOLUTE_URL),
        ));
    }

    /**
     * @throws NotFoundHttpException
     * @throws InvalidArgumentException
     * @throws LogicException
     */
    public function part(Request $request, string $name, int $page): Response
    {
        $xml = $this->builder->buildPart($request->getSchemeAndHttpHost(), $name, $page);
        if (null === $xml) {
            throw new NotFoundHttpException('No such sitemap.');
        }

        return $this->respond($request, $xml);
    }

    /**
     * The same for everybody: cacheable, validated by ETag, never part of a session.
     *
     * @throws InvalidArgumentException
     */
    private function respond(Request $request, string $xml): Response
    {
        $response = new Response($xml, Response::HTTP_OK, ['Content-Type' => 'application/xml']);
        $response->headers->set(AbstractSessionListener::NO_AUTO_CACHE_CONTROL_HEADER, 'true');
        $response->setPublic();
        $response->setMaxAge(3600);
        $response->setEtag(md5($xml));
        $response->isNotModified($request);

        return $response;
    }
}

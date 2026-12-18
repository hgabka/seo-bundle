<?php

namespace Hgabka\SeoBundle\EventListener;

use Doctrine\ORM\EntityManagerInterface;
use Hgabka\NodeBundle\Event\NodeEvent;
use Hgabka\SeoBundle\Entity\Seo;
use Hgabka\SeoBundle\Repository\SeoRepository;

/**
 * A discarded draft takes its SEO data with it (the removal is only scheduled: the node bundle flushes).
 */
readonly class DiscardDraftListener
{
    public function __construct(private EntityManagerInterface $em)
    {
    }

    public function onDiscardDraft(NodeEvent $event): void
    {
        $page = $event->getPage();
        if (null === $page || null === $page->getId()) {
            return;
        }

        $repository = $this->em->getRepository(Seo::class);
        $seo = $repository instanceof SeoRepository ? $repository->findFor($page) : null;
        if (null !== $seo) {
            $this->em->remove($seo);
        }
    }
}

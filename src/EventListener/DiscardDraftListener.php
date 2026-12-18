<?php

namespace Hgabka\SeoBundle\EventListener;

use Doctrine\ORM\EntityManagerInterface;
use Hgabka\NodeBundle\Event\NodeEvent;
use Hgabka\SeoBundle\Entity\Seo;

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
        if (null === $page->getId()) {
            return;
        }

        $seo = $this->em->getRepository(Seo::class)->findFor($page);
        if (null !== $seo) {
            $this->em->remove($seo);
        }
    }
}

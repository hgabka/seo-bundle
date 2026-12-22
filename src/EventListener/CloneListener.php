<?php

namespace Hgabka\SeoBundle\EventListener;

use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Doctrine\ORM\EntityManager;
use Doctrine\ORM\Exception\ORMException;
use Doctrine\ORM\ORMInvalidArgumentException;
use Hgabka\SeoBundle\Entity\Seo;
use Hgabka\UtilsBundle\Entity\EntityInterface;
use Hgabka\UtilsBundle\Event\DeepCloneAndSaveEvent;
use Hgabka\UtilsBundle\Helper\CloneHelper;

/**
 * This event will make sure the seo metadata is copied when a page is cloned.
 */
readonly class CloneListener
{
    /**
     * @param EntityManager $em The entity manager
     */
    public function __construct(private EntityManager $em, private CloneHelper $cloneHelper)
    {
    }

    /**
     * @throws ORMException
     * @throws ORMInvalidArgumentException
     * @throws UniqueConstraintViolationException
     */
    public function postDeepCloneAndSave(DeepCloneAndSaveEvent $event): void
    {
        $originalEntity = $event->getEntity();

        // Seo itself is not an EntityInterface: cloning a seo (below) fires this event again for the seo, which has no seo
        if ($originalEntity instanceof EntityInterface) {
            // @var Seo $seo
            $seo = $this->em->getRepository(Seo::class)->findFor($originalEntity);

            if (null !== $seo) {
                $clonedSeo = $this->cloneHelper->deepCloneAndSave($seo);
                $clonedEntity = $event->getClonedEntity();
                if (!$clonedSeo instanceof Seo || !$clonedEntity instanceof EntityInterface) {
                    return;
                }
                $clonedSeo->setRef($clonedEntity);

                $this->em->persist($clonedSeo);
                $this->em->flush();
            }
        }
    }
}

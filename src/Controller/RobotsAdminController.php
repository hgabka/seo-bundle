<?php

namespace Hgabka\SeoBundle\Controller;

use Hgabka\SeoBundle\Entity\Robots;

/**
 * @extends AbstractSingletonAdminController<Robots>
 */
class RobotsAdminController extends AbstractSingletonAdminController
{
    protected function findSubject(): ?object
    {
        return $this->doctrine->getRepository(Robots::class)->findOneBy([]);
    }

    protected function createSubject(): object
    {
        return new Robots();
    }

    protected function getUnsavedWarning(): string
    {
        return 'hg_seo.robots.warning';
    }

    /**
     * @param Robots $subject
     */
    protected function prepareSubject(object $subject): void
    {
        if (null === $subject->getRobotsTxt()) {
            $default = $this->getParameter('robots_default');
            $subject->setRobotsTxt(is_string($default) ? $default : null);
        }
    }
}

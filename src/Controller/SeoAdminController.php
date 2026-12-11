<?php

namespace Hgabka\SeoBundle\Controller;

use Hgabka\SeoBundle\Entity\Seo;

/**
 * @extends AbstractSingletonAdminController<Seo>
 */
class SeoAdminController extends AbstractSingletonAdminController
{
    protected function findSubject(): ?object
    {
        return $this->doctrine->getRepository(Seo::class)->findGeneral();
    }

    protected function createSubject(): object
    {
        return new Seo()->setRef(null);
    }

    protected function getUnsavedWarning(): string
    {
        return 'hg_seo.seo.warning';
    }
}

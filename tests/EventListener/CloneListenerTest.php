<?php

namespace Hgabka\SeoBundle\Tests\EventListener;

use Doctrine\ORM\EntityManager;
use Hgabka\SeoBundle\Entity\Seo;
use Hgabka\SeoBundle\EventListener\CloneListener;
use Hgabka\SeoBundle\Repository\SeoRepository;
use Hgabka\SeoBundle\Tests\Fixtures\TestPage;
use Hgabka\UtilsBundle\Event\DeepCloneAndSaveEvent;
use Hgabka\UtilsBundle\Helper\CloneHelper;
use PHPUnit\Framework\TestCase;

/**
 * @coversNothing
 */
class CloneListenerTest extends TestCase
{
    public function testTheSeoOfAClonedPageIsClonedAndPointsAtTheCopy(): void
    {
        $page = new TestPage(5, 'Original');
        $copy = new TestPage(6, 'Copy');
        $seo = new Seo()->setMetaTitle('Title');
        $clonedSeo = new Seo();

        $repository = $this->createMock(SeoRepository::class);
        $repository->expects($this->once())->method('findFor')->with($page)->willReturn($seo);
        $em = $this->createMock(EntityManager::class);
        $em->expects($this->atLeastOnce())->method('getRepository')->with(Seo::class)->willReturn($repository);
        $em->expects($this->once())->method('persist')->with($clonedSeo);
        $cloneHelper = $this->createMock(CloneHelper::class);
        $cloneHelper->expects($this->once())->method('deepCloneAndSave')->with($seo)->willReturn($clonedSeo);

        new CloneListener($em, $cloneHelper)->postDeepCloneAndSave(new DeepCloneAndSaveEvent($page, $copy));

        $this->assertSame(6, $clonedSeo->getRefId());
    }

    public function testClonedSeoDoesNotGetItsOwnSeoLookedUp(): void
    {
        // cloning the seo fires the same event again, now with the Seo as the entity (it is not an EntityInterface)
        $em = $this->createMock(EntityManager::class);
        $em->expects($this->never())->method('getRepository');
        $cloneHelper = $this->createMock(CloneHelper::class);
        $cloneHelper->expects($this->never())->method('deepCloneAndSave');

        new CloneListener($em, $cloneHelper)->postDeepCloneAndSave(new DeepCloneAndSaveEvent(new Seo(), new Seo()));
    }

    public function testAPageWithoutSeoIsLeftAlone(): void
    {
        $repository = $this->createStub(SeoRepository::class);
        $repository->method('findFor')->willReturn(null);
        $em = $this->createMock(EntityManager::class);
        $em->method('getRepository')->willReturn($repository);
        $em->expects($this->never())->method('persist');
        $cloneHelper = $this->createMock(CloneHelper::class);
        $cloneHelper->expects($this->never())->method('deepCloneAndSave');

        new CloneListener($em, $cloneHelper)->postDeepCloneAndSave(new DeepCloneAndSaveEvent(new TestPage(5, 'A'), new TestPage(6, 'B')));
    }
}

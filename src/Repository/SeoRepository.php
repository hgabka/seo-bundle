<?php

namespace Hgabka\SeoBundle\Repository;

use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use Hgabka\SeoBundle\Entity\Seo;
use Hgabka\UtilsBundle\Helper\ClassLookup;
use SortDirection;

/**
 * Repository for Seo.
 *
 * @extends ServiceEntityRepository<Seo>
 */
class SeoRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Seo::class);
    }

    /**
     * Find the seo information for the given entity.
     *
     * @param mixed $entity
     *
     * @return Seo
     */
    public function findFor($entity): ?object
    {
        return $this->findOneBy(['refId' => $entity->getId(), 'refEntityName' => ClassLookup::getClass($entity)]);
    }

    /**
     * @param AbstractEntity $entity
     *
     * @return Seo
     */
    public function findOrCreateFor($entity): object
    {
        $seo = $this->findFor($entity);

        if (null === $seo) {
            $seo = new Seo();
            $seo->setRef($entity);
        }

        return $seo;
    }

    public function findGeneral(): mixed
    {
        return
            $this
                ->createQueryBuilder('s')
                ->where('s.refId IS NULL')
                ->andWhere('s.refEntityName IS NULL')
                ->orderBy('s.id', SortDirection::Descending)
                ->setMaxResults(1)
                ->getQuery()
                ->getOneOrNullResult()
        ;
    }
}

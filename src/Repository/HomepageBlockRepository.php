<?php
// src/Repository/HomepageBlockRepository.php

namespace App\Repository;

use App\Entity\HomepageBlock;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

class HomepageBlockRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, HomepageBlock::class);
    }

    /**
     * @return HomepageBlock[]
     */
    public function findPublished(): array
    {
        return $this->createQueryBuilder('h')
            ->andWhere('h.published = true')
            ->orderBy('h.section', 'ASC')
            ->addOrderBy('h.sortOrder', 'ASC')
            ->getQuery()
            ->getResult();
    }
}
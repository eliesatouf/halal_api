<?php
// src/Repository/DirectoryEntryRepository.php

namespace App\Repository;

use App\Entity\DirectoryEntry;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<DirectoryEntry>
 */
class DirectoryEntryRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, DirectoryEntry::class);
    }

    /**
     * Featured entries for the homepage teaser.
     * @return DirectoryEntry[]
     */
    public function findFeatured(int $limit = 6): array
    {
        return $this->createQueryBuilder('d')
            ->andWhere('d.published = :published')
            ->andWhere('d.featured = :featured')
            ->setParameter('published', true)
            ->setParameter('featured', true)
            ->orderBy('d.name', 'ASC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }
}
<?php
// src/Repository/NewsPostRepository.php

namespace App\Repository;

use App\Entity\NewsPost;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

class NewsPostRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, NewsPost::class);
    }

    /**
     * @return NewsPost[]
     */
    public function findPublished(): array
    {
        return $this->createQueryBuilder('n')
            ->andWhere('n.published = true')
            ->orderBy('n.publishedOn', 'DESC')
            ->addOrderBy('n.createdOn', 'DESC')
            ->getQuery()
            ->getResult();
    }

    public function findPublishedBySlug(string $slug): ?NewsPost
    {
        return $this->createQueryBuilder('n')
            ->andWhere('n.slug = :slug')
            ->andWhere('n.published = true')
            ->setParameter('slug', $slug)
            ->getQuery()
            ->getOneOrNullResult();
    }
}
<?php
// src/Repository/InquiryStatusHistoryRepository.php

namespace App\Repository;

use App\Entity\InquiryStatusHistory;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

class InquiryStatusHistoryRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, InquiryStatusHistory::class);
    }

    /**
     * @return InquiryStatusHistory[]
     */
    public function findByInquiry(int $inquiryId): array
    {
        return $this->createQueryBuilder('h')
            ->andWhere('h.inquiry = :inquiryId')
            ->setParameter('inquiryId', $inquiryId)
            ->orderBy('h.changedOn', 'DESC')
            ->getQuery()
            ->getResult();
    }
}
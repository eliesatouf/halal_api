<?php
// src/State/ConvertInquiryToPartnerProcessor.php

namespace App\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\Entity\Inquiry;
use App\Entity\Partner;
use App\Repository\InquiryRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class ConvertInquiryToPartnerProcessor implements ProcessorInterface
{
    public function __construct(
        private EntityManagerInterface $em,
        private InquiryRepository $inquiries,
    ) {}

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): Partner
    {
        $inquiry = $this->inquiries->find($uriVariables['id'] ?? null);
        if (!$inquiry) {
            throw new NotFoundHttpException('Inquiry not found');
        }

        $partner = new Partner();
        $partner->setOrganization($inquiry->getOrganization() ?? $inquiry->getName());
        $partner->setContactName($inquiry->getName());
        $partner->setContactEmail($inquiry->getEmail());
        $partner->setPhone($inquiry->getPhone());
        $partner->setType(Partner::TYPE_CORPORATE);
        $partner->setTier(Partner::TIER_SUPPORTING);
        $partner->setStatus(Partner::STATUS_PROSPECT);
        $partner->setDescription($inquiry->getMessage());
        $partner->setSourceInquiry($inquiry);
        $partner->setYear(2026);

        $inquiry->setStatus(Inquiry::STATUS_WON);

        $this->em->persist($partner);
        $this->em->flush();

        return $partner;
    }
}
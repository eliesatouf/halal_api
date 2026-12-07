<?php
// src/Controller/InquiryHistoryController.php

namespace App\Controller;

use App\Entity\Inquiry;
use App\Repository\InquiryStatusHistoryRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

class InquiryHistoryController extends AbstractController
{
    #[Route('/api/inquiries/{id}/history', name: 'api_inquiry_history', methods: ['GET'], requirements: ['id' => '\d+'])]
    #[IsGranted('ROLE_STAFF')]
    public function __invoke(int $id, InquiryStatusHistoryRepository $repo): JsonResponse
    {
        $items = $repo->findByInquiry($id);

        $data = array_map(fn($h) => [
            'id' => $h->getId(),
            'field' => $h->getField(),
            'fromValue' => $h->getFromValue(),
            'toValue' => $h->getToValue(),
            'changedOn' => $h->getChangedOn()->format(\DateTimeInterface::ATOM),
            'changedBy' => $h->getChangedBy() ? [
                'id' => (string) $h->getChangedBy()->getId(),
                'email' => $h->getChangedBy()->getEmail(),
                'givenName' => $h->getChangedBy()->getGivenName(),
                'familyName' => $h->getChangedBy()->getFamilyName(),
            ] : null,
        ], $items);

        return $this->json($data);
    }
}
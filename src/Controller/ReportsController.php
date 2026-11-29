<?php
// src/Controller/ReportsController.php

namespace App\Controller;

use App\Service\ReportsService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

class ReportsController extends AbstractController
{
    #[Route('/api/reports/summary', name: 'api_reports_summary', methods: ['GET'])]
    #[IsGranted('ROLE_STAFF')]
    public function summary(Request $request, ReportsService $reports): JsonResponse
    {
        return $this->json($reports->getSummary(
            $request->query->get('from'),
            $request->query->get('to')
        ));
    }
}
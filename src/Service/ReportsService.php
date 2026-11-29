<?php
// src/Service/ReportsService.php

namespace App\Service;

use Doctrine\ORM\EntityManagerInterface;

class ReportsService
{
    public function __construct(private EntityManagerInterface $em) {}

    public function getSummary(?string $from = null, ?string $to = null): array
    {
        [$fromDate, $toDate] = $this->resolveDateRange($from, $to);

        return [
            'period' => [
                'from' => $fromDate->format('Y-m-d'),
                'to' => $toDate->format('Y-m-d'),
            ],
            'inquiries' => $this->inquiryReport($fromDate, $toDate),
            'exhibitors' => $this->exhibitorReport($fromDate, $toDate),
            'partners' => $this->partnerReport($fromDate, $toDate),
            'directory' => $this->directoryReport($fromDate, $toDate),
            'generatedAt' => (new \DateTimeImmutable())->format(\DateTimeInterface::ATOM),
        ];
    }

    private function resolveDateRange(?string $from, ?string $to): array
    {
        $fromDate = $from ? new \DateTime($from) : new \DateTime('-6 months');
        $toDate = $to ? new \DateTime($to) : new \DateTime('now');
        return [$fromDate, $toDate];
    }

    // ---------- INQUIRIES ----------

    private function inquiryReport(\DateTime $from, \DateTime $to): array
    {
        $conn = $this->em->getConnection();
        $params = ['from' => $from->format('Y-m-d 00:00:00'), 'to' => $to->format('Y-m-d 23:59:59')];

        $total = (int) $conn->fetchOne(
            'SELECT COUNT(*) FROM inquiry WHERE created_on BETWEEN :from AND :to',
            $params
        );

        $byStatus = array_map('intval', $conn->fetchAllKeyValue(
            'SELECT status, COUNT(*) FROM inquiry WHERE created_on BETWEEN :from AND :to GROUP BY status',
            $params
        ));
        $byType = array_map('intval', $conn->fetchAllKeyValue(
            'SELECT type, COUNT(*) FROM inquiry WHERE created_on BETWEEN :from AND :to GROUP BY type',
            $params
        ));

        // Conversion funnel
        $funnel = [
            'received' => $total,
            'contacted' => ($byStatus['contacted'] ?? 0) + ($byStatus['qualified'] ?? 0) + ($byStatus['won'] ?? 0),
            'qualified' => ($byStatus['qualified'] ?? 0) + ($byStatus['won'] ?? 0),
            'won' => $byStatus['won'] ?? 0,
            'lost' => $byStatus['lost'] ?? 0,
        ];

        // Monthly trend
        $monthly = $conn->fetchAllAssociative(
            "SELECT DATE_FORMAT(created_on, '%Y-%m') AS month, COUNT(*) AS count
             FROM inquiry
             WHERE created_on BETWEEN :from AND :to
             GROUP BY month
             ORDER BY month ASC",
            $params
        );

        // Average response time (first contacted → won, or created → won)
        $avgDaysToWin = $conn->fetchOne(
            "SELECT AVG(TIMESTAMPDIFF(DAY, created_on, updated_on))
             FROM inquiry
             WHERE status = 'won' AND created_on BETWEEN :from AND :to",
            $params
        );

        return [
            'total' => $total,
            'byStatus' => $byStatus,
            'byType' => $byType,
            'funnel' => $funnel,
            'conversionRate' => $total > 0 ? round(($funnel['won'] / $total) * 100, 1) : 0,
            'avgDaysToWin' => $avgDaysToWin ? round((float) $avgDaysToWin, 1) : null,
            'monthly' => $monthly,
        ];
    }

    // ---------- EXHIBITORS ----------

    private function exhibitorReport(\DateTime $from, \DateTime $to): array
    {
        $conn = $this->em->getConnection();
        $params = ['from' => $from->format('Y-m-d 00:00:00'), 'to' => $to->format('Y-m-d 23:59:59')];

        $total = (int) $conn->fetchOne('SELECT COUNT(*) FROM exhibitor');

        $byStatus = array_map('intval', $conn->fetchAllKeyValue(
            'SELECT status, COUNT(*) FROM exhibitor GROUP BY status'
        ));
        $byTier = array_map('intval', $conn->fetchAllKeyValue(
            'SELECT package_tier, COUNT(*) FROM exhibitor GROUP BY package_tier'
        ));
        $byCategory = array_map('intval', $conn->fetchAllKeyValue(
            'SELECT category, COUNT(*) FROM exhibitor GROUP BY category'
        ));
        $byPayment = array_map('intval', $conn->fetchAllKeyValue(
            'SELECT payment_status, COUNT(*) FROM exhibitor GROUP BY payment_status'
        ));

        $monthly = $conn->fetchAllAssociative(
            "SELECT DATE_FORMAT(created_on, '%Y-%m') AS month, COUNT(*) AS count
             FROM exhibitor
             WHERE created_on BETWEEN :from AND :to
             GROUP BY month
             ORDER BY month ASC",
            $params
        );

        $confirmedCount = ($byStatus['confirmed'] ?? 0) + ($byStatus['paid'] ?? 0);
        $paidCount = $byPayment['paid'] ?? 0;

        return [
            'total' => $total,
            'byStatus' => $byStatus,
            'byTier' => $byTier,
            'byCategory' => $byCategory,
            'byPayment' => $byPayment,
            'confirmedCount' => $confirmedCount,
            'paidCount' => $paidCount,
            'paidRate' => $total > 0 ? round(($paidCount / $total) * 100, 1) : 0,
            'monthly' => $monthly,
        ];
    }

    // ---------- PARTNERS ----------

    private function partnerReport(\DateTime $from, \DateTime $to): array
    {
        $conn = $this->em->getConnection();
        $params = ['from' => $from->format('Y-m-d 00:00:00'), 'to' => $to->format('Y-m-d 23:59:59')];

        $total = (int) $conn->fetchOne('SELECT COUNT(*) FROM partner');

        $byStatus = array_map('intval', $conn->fetchAllKeyValue(
            'SELECT status, COUNT(*) FROM partner GROUP BY status'
        ));
        $byTier = array_map('intval', $conn->fetchAllKeyValue(
            'SELECT tier, COUNT(*) FROM partner GROUP BY tier'
        ));
        $byType = array_map('intval', $conn->fetchAllKeyValue(
            'SELECT type, COUNT(*) FROM partner GROUP BY type'
        ));

        return [
            'total' => $total,
            'byStatus' => $byStatus,
            'byTier' => $byTier,
            'byType' => $byType,
            'confirmedCount' => $byStatus['confirmed'] ?? 0,
            'strategicCount' => $byTier['strategic'] ?? 0,
        ];
    }

    // ---------- DIRECTORY ----------

    private function directoryReport(\DateTime $from, \DateTime $to): array
    {
        $conn = $this->em->getConnection();
        $params = ['from' => $from->format('Y-m-d 00:00:00'), 'to' => $to->format('Y-m-d 23:59:59')];

        $total = (int) $conn->fetchOne('SELECT COUNT(*) FROM directory_entry');
        $published = (int) $conn->fetchOne('SELECT COUNT(*) FROM directory_entry WHERE published = 1');
        $featured = (int) $conn->fetchOne('SELECT COUNT(*) FROM directory_entry WHERE featured = 1');

        $byCategory = array_map('intval', $conn->fetchAllKeyValue(
            'SELECT category, COUNT(*) FROM directory_entry GROUP BY category'
        ));
        $byHalalStatus = array_map('intval', $conn->fetchAllKeyValue(
            'SELECT halal_status, COUNT(*) FROM directory_entry GROUP BY halal_status'
        ));
        $byCity = array_map('intval', $conn->fetchAllKeyValue(
            'SELECT city, COUNT(*) FROM directory_entry GROUP BY city ORDER BY COUNT(*) DESC LIMIT 10'
        ));

        $monthly = $conn->fetchAllAssociative(
            "SELECT DATE_FORMAT(created_on, '%Y-%m') AS month, COUNT(*) AS count
             FROM directory_entry
             WHERE created_on BETWEEN :from AND :to
             GROUP BY month
             ORDER BY month ASC",
            $params
        );

        return [
            'total' => $total,
            'published' => $published,
            'draft' => $total - $published,
            'featured' => $featured,
            'byCategory' => $byCategory,
            'byHalalStatus' => $byHalalStatus,
            'byCity' => $byCity,
            'monthly' => $monthly,
        ];
    }
}
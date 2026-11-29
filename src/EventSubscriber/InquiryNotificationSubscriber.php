<?php
// src/EventSubscriber/InquiryNotificationSubscriber.php

namespace App\EventSubscriber;

use App\Entity\Inquiry;
use App\Service\EmailService;
use Doctrine\Bundle\DoctrineBundle\Attribute\AsDoctrineListener;
use Doctrine\ORM\Event\PostPersistEventArgs;
use Doctrine\ORM\Events;
use Psr\Log\LoggerInterface;


#[AsDoctrineListener(event: Events::postPersist, connection: 'default')]
class InquiryNotificationSubscriber
{
    public function __construct(
        private EmailService $emailService,
        private LoggerInterface $logger,
    ) {}

    public function postPersist(PostPersistEventArgs $args): void
    {
        $entity = $args->getObject();

        if (!$entity instanceof Inquiry) {
            return;
        }

        $this->sendInquiryAcknowledgement($entity);
    }

    private function sendInquiryAcknowledgement(Inquiry $inquiry): void
    {
        try {
            $this->emailService->sendMail(
                $inquiry->getEmail(),
                'We received your inquiry — Makati Halal Expo 2026',
                'emails/inquiry_acknowledgement.html.twig',
                ['inquiry' => $inquiry]
            );
        } catch (\Throwable $e) {
            $this->logger->error('Failed to send inquiry acknowledgement', [
                'inquiry_id' => $inquiry->getId(),
                'email' => $inquiry->getEmail(),
                'error' => $e->getMessage(),
            ]);
        }
    }
}
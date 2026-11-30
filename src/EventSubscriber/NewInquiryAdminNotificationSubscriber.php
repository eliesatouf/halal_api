<?php
// src/EventSubscriber/NewInquiryAdminNotificationSubscriber.php

namespace App\EventSubscriber;

use App\Entity\Inquiry;
use App\Service\EmailService;
use App\Service\SettingsService;
use Doctrine\Bundle\DoctrineBundle\Attribute\AsDoctrineListener;
use Doctrine\ORM\Event\PostPersistEventArgs;
use Doctrine\ORM\Events;
use Psr\Log\LoggerInterface;

#[AsDoctrineListener(event: Events::postPersist, connection: 'default')]
class NewInquiryAdminNotificationSubscriber
{
    public function __construct(
        private EmailService $emailService,
        private SettingsService $settingsService,
        private LoggerInterface $logger,
    ) {}

    public function postPersist(PostPersistEventArgs $args): void
    {
        $entity = $args->getObject();
        if (!$entity instanceof Inquiry) {
            return;
        }

        // Resolve recipient — dedicated admin notification address,
        // falling back to the public CONTACT_EMAIL
        $recipient = $this->settingsService->get('ADMIN_NOTIFICATION_EMAIL')
            ?? $this->settingsService->get('CONTACT_EMAIL');

        if (!$recipient) {
            $this->logger->warning('New inquiry notification skipped — no ADMIN_NOTIFICATION_EMAIL or CONTACT_EMAIL configured', [
                'inquiry_id' => $entity->getId(),
            ]);
            return;
        }

        $typeLabel = ucwords(str_replace('_', ' ', $entity->getType() ?? 'general'));
        $subject = "New inquiry: {$entity->getName()} ({$typeLabel})";

        try {
            $this->emailService->sendMail(
                $recipient,
                $subject,
                'email/new_inquiry_admin.html.twig',
                ['inquiry' => $entity]
            );
        } catch (\Throwable $e) {
            // Never break inquiry submission because of a notification failure
            $this->logger->error('Failed to send new-inquiry admin notification', [
                'inquiry_id' => $entity->getId(),
                'recipient' => $recipient,
                'error' => $e->getMessage(),
            ]);
        }
    }
}
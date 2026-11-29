<?php
// src/EventSubscriber/AssignmentNotificationSubscriber.php

namespace App\EventSubscriber;

use App\Entity\Inquiry;
use App\Service\EmailService;
use Doctrine\Bundle\DoctrineBundle\Attribute\AsDoctrineListener;
use Doctrine\Bundle\DoctrineBundle\EventSubscriber\EventSubscriberInterface;
use Doctrine\ORM\Event\PostPersistEventArgs;
use Doctrine\ORM\Event\PostUpdateEventArgs;
use Doctrine\ORM\Events;
use Psr\Log\LoggerInterface;



#[AsDoctrineListener(event: Events::postUpdate, connection: 'default')]
#[AsDoctrineListener(event: Events::postPersist, connection: 'default')]
class AssignmentNotificationSubscriber implements EventSubscriberInterface
{
    public function __construct(
        private EmailService $emailService,
        private LoggerInterface $logger,
    ) {}

    public function getSubscribedEvents(): array
    {
        return [
            Events::postUpdate,
            Events::postPersist,
        ];
    }

    public function postUpdate(PostUpdateEventArgs $args): void
    {
        $this->handle($args);
    }

    public function postPersist(PostPersistEventArgs $args): void
    {
        $this->handle($args);
    }

    private function handle(PostUpdateEventArgs|PostPersistEventArgs $args): void
    {
        $entity = $args->getObject();
        if (!$entity instanceof Inquiry) {
            return;
        }

        $em = $args->getObjectManager();
        $uow = $em->getUnitOfWork();
        $changes = $uow->getEntityChangeSet($entity);

        if (isset($changes['assignedTo'])) {
            [$old, $new] = $changes['assignedTo'];
            if ($new !== null && $new !== $old) {
                $this->notifyAssignedStaff($entity, $new);
            }
        }

        if (isset($changes['status'])) {
            [$old, $new] = $changes['status'];
            if ($new === Inquiry::STATUS_WON && $old !== Inquiry::STATUS_WON) {
                $this->notifySubmitterWon($entity);
            }
        }
    }

    private function notifyAssignedStaff(Inquiry $inquiry, $staff): void
    {
        if (!$staff || !$staff->getEmail()) {
            return;
        }

        try {
            $this->emailService->sendMail(
                $staff->getEmail(),
                "New inquiry assigned: {$inquiry->getName()}",
                'emails/assignment_notification.html.twig',
                ['inquiry' => $inquiry, 'staff' => $staff]
            );
        } catch (\Throwable $e) {
            $this->logger->error('Failed to send assignment notification', [
                'inquiry_id' => $inquiry->getId(),
                'staff_email' => $staff->getEmail(),
                'error' => $e->getMessage(),
            ]);
        }
    }

    private function notifySubmitterWon(Inquiry $inquiry): void
    {
        try {
            $this->emailService->sendMail(
                $inquiry->getEmail(),
                'Great news — your Makati Halal Expo inquiry is confirmed',
                'emails/inquiry_won.html.twig',
                ['inquiry' => $inquiry]
            );
        } catch (\Throwable $e) {
            $this->logger->error('Failed to send won notification', [
                'inquiry_id' => $inquiry->getId(),
                'error' => $e->getMessage(),
            ]);
        }
    }
}
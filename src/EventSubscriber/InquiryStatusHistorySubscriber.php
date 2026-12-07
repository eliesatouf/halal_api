<?php
// src/EventSubscriber/InquiryStatusHistorySubscriber.php

namespace App\EventSubscriber;

use App\Entity\Inquiry;
use App\Entity\InquiryStatusHistory;
use Doctrine\Bundle\DoctrineBundle\Attribute\AsDoctrineListener;
use Doctrine\ORM\Event\PostUpdateEventArgs;
use Doctrine\ORM\Events;
use Symfony\Bundle\SecurityBundle\Security;
use Psr\Log\LoggerInterface;

#[AsDoctrineListener(event: Events::postUpdate, connection: 'default')]
class InquiryStatusHistorySubscriber
{
    public function __construct(
        private Security $security,
        private LoggerInterface $logger,
    ) {}

    public function postUpdate(PostUpdateEventArgs $args): void
    {
        
        $this->logger->info('INQUIRY HISTORY SUBSCRIBER FIRED', [
            'class' => get_class($args->getObject()),
        ]);

        $entity = $args->getObject();
        if (!$entity instanceof Inquiry) {
            return;
        }

        $em = $args->getObjectManager();
        $changes = $em->getUnitOfWork()->getEntityChangeSet($entity);

        // Track status change
        if (isset($changes['status'])) {
            [$old, $new] = $changes['status'];
            if ($old !== $new) {
                $this->record($em, $entity, InquiryStatusHistory::FIELD_STATUS, $old, $new);
            }
        }

        // Track assignment change
        if (isset($changes['assignedTo'])) {
            [$old, $new] = $changes['assignedTo'];
            $oldLabel = $old ? $this->userLabel($old) : null;
            $newLabel = $new ? $this->userLabel($new) : null;
            if ($oldLabel !== $newLabel) {
                $this->record($em, $entity, InquiryStatusHistory::FIELD_ASSIGNED_TO, $oldLabel, $newLabel);
            }
        }
    }

    private function record($em, Inquiry $inquiry, string $field, ?string $from, ?string $to): void
    {
        
        $this->logger->info('RECORDING HISTORY', [
            'inquiry_id' => $inquiry->getId(),
            'field' => $field,
            'from' => $from,
            'to' => $to,
        ]);
        
        try {
            $history = new InquiryStatusHistory();
            $history->setInquiry($inquiry);
            $history->setField($field);
            $history->setFromValue($from);
            $history->setToValue($to);

            $user = $this->security->getUser();
            if ($user instanceof \App\Entity\User) {
                $history->setChangedBy($user);
            }

            $em->persist($history);
            $em->flush();
        } catch (\Throwable $e) {
            $this->logger->error('Failed to record inquiry status history', [
                'inquiry_id' => $inquiry->getId(),
                'field' => $field,
                'error' => $e->getMessage(),
            ]);
        }
    }

    private function userLabel($user): string
    {
        $name = trim(($user->getGivenName() ?? '') . ' ' . ($user->getFamilyName() ?? ''));
        return $name !== '' ? $name : ($user->getEmail() ?? 'Unknown');
    }
}
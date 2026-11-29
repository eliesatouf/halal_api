<?php
namespace App\EventSubscriber;

use App\Entity\Exhibitor;
use App\Service\EmailService;
use Doctrine\Bundle\DoctrineBundle\Attribute\AsDoctrineListener;
use Doctrine\ORM\Event\PostPersistEventArgs;
use Doctrine\ORM\Event\PostUpdateEventArgs;
use Doctrine\ORM\Events;
use Psr\Log\LoggerInterface;

#[AsDoctrineListener(event: Events::postUpdate, connection: 'default')]
#[AsDoctrineListener(event: Events::postPersist, connection: 'default')]
class ExhibitorNotificationSubscriber
{
    public function __construct(
        private EmailService $emailService,
        private LoggerInterface $logger,
    ) {}

    public function postPersist(PostPersistEventArgs $args): void
    {
        $entity = $args->getObject();
        if (!$entity instanceof Exhibitor) {
            return;
        }

        if ($this->isConfirmed($entity)) {
            $this->sendWelcome($entity);
        }
    }

    public function postUpdate(PostUpdateEventArgs $args): void
    {
        $entity = $args->getObject();
        if (!$entity instanceof Exhibitor) {
            return;
        }

        $em = $args->getObjectManager();
        $changes = $em->getUnitOfWork()->getEntityChangeSet($entity);

        if (isset($changes['status'])) {
            [$old, $new] = $changes['status'];
            $wasConfirmed = $this->isConfirmedStatus($old);
            $nowConfirmed = $this->isConfirmedStatus($new);

            if (!$wasConfirmed && $nowConfirmed) {
                $this->sendWelcome($entity);
            }
        }
    }

    private function isConfirmed(Exhibitor $exhibitor): bool
    {
        return $this->isConfirmedStatus($exhibitor->getStatus());
    }

    private function isConfirmedStatus(?string $status): bool
    {
        return in_array($status, [Exhibitor::STATUS_CONFIRMED, Exhibitor::STATUS_PAID], true);
    }

    private function sendWelcome(Exhibitor $exhibitor): void
    {
        if (!$exhibitor->getContactEmail()) {
            return;
        }

        $tierLabel = match ($exhibitor->getPackageTier()) {
            Exhibitor::TIER_SPONSOR => 'Sponsor',
            Exhibitor::TIER_PARTNER => 'Partner',
            default => 'Exhibitor',
        };

        $subject = "Welcome to the Makati Halal Expo 2026 — {$tierLabel} Confirmation";

        try {
            $this->emailService->sendMail(
                $exhibitor->getContactEmail(),
                $subject,
                'email/exhibitor_welcome.html.twig',
                ['exhibitor' => $exhibitor]
            );
        } catch (\Throwable $e) {
            $this->logger->error('Failed to send exhibitor welcome email', [
                'exhibitor_id' => $exhibitor->getId(),
                'email' => $exhibitor->getContactEmail(),
                'error' => $e->getMessage(),
            ]);
        }
    }
}
<?php
namespace App\EventSubscriber;

use App\Entity\Partner;
use App\Service\EmailService;
use Doctrine\Bundle\DoctrineBundle\Attribute\AsDoctrineListener;
use Doctrine\ORM\Event\PostPersistEventArgs;
use Doctrine\ORM\Event\PostUpdateEventArgs;
use Doctrine\ORM\Events;
use Psr\Log\LoggerInterface;

#[AsDoctrineListener(event: Events::postUpdate, connection: 'default')]
#[AsDoctrineListener(event: Events::postPersist, connection: 'default')]
class PartnerNotificationSubscriber
{
    public function __construct(
        private EmailService $emailService,
        private LoggerInterface $logger,
    ) {}

    public function postPersist(PostPersistEventArgs $args): void
    {
        $entity = $args->getObject();
        if (!$entity instanceof Partner) {
            return;
        }

        if ($entity->getStatus() === Partner::STATUS_CONFIRMED) {
            $this->sendWelcome($entity);
        }
    }

    public function postUpdate(PostUpdateEventArgs $args): void
    {
        $entity = $args->getObject();
        if (!$entity instanceof Partner) {
            return;
        }

        $em = $args->getObjectManager();
        $changes = $em->getUnitOfWork()->getEntityChangeSet($entity);

        if (isset($changes['status'])) {
            [$old, $new] = $changes['status'];
            if ($old !== Partner::STATUS_CONFIRMED && $new === Partner::STATUS_CONFIRMED) {
                $this->sendWelcome($entity);
            }
        }
    }

    private function sendWelcome(Partner $partner): void
    {
        if (!$partner->getContactEmail()) {
            return;
        }

        $tierLabel = $partner->getTier() === Partner::TIER_STRATEGIC ? 'Strategic' : 'Supporting';
        $subject = "Welcome to the Makati Halal Expo 2026 — {$tierLabel} Partnership Confirmed";

        try {
            $this->emailService->sendMail(
                $partner->getContactEmail(),
                $subject,
                'email/partner_welcome.html.twig',
                ['partner' => $partner]
            );
        } catch (\Throwable $e) {
            $this->logger->error('Failed to send partner welcome email', [
                'partner_id' => $partner->getId(),
                'email' => $partner->getContactEmail(),
                'error' => $e->getMessage(),
            ]);
        }
    }
}
<?php
namespace App\EventSubscriber;

use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Attribute\AsDoctrineListener;
use Doctrine\ORM\Event\PreUpdateEventArgs;
use Doctrine\ORM\Events;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

#[AsDoctrineListener(event: Events::preUpdate, connection: 'default')]
class UserPasswordHashSubscriber
{
    public function __construct(
        private UserPasswordHasherInterface $passwordHasher,
    ) {}

    public function preUpdate(PreUpdateEventArgs $args): void
    {
        $entity = $args->getObject();
        if (!$entity instanceof User) {
            return;
        }

        // If newPassword was set via PATCH, hash it and replace the password
        $newPassword = $entity->getNewPassword();
        if ($newPassword !== null && $newPassword !== '') {
            $hashed = $this->passwordHasher->hashPassword($entity, $newPassword);
            $entity->setPassword($hashed);
            $entity->setNewPassword(null); // clear it

            // Force Doctrine to detect the password change
            $args->getObjectManager()->getUnitOfWork()->propertyChanged(
                $entity, 'password', null, $hashed
            );
        }

        // Always clear newPassword so it never persists
        $entity->setNewPassword(null);
    }
}   
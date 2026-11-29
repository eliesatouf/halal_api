<?php
// src/Service/GoogleService.php

namespace App\Service;

use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use KnpU\OAuth2ClientBundle\Client\ClientRegistry;
use League\OAuth2\Client\Provider\GoogleUser;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class GoogleService
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private ClientRegistry $clientRegistry,
        private UserPasswordHasherInterface $passwordHasher
    ) {}

    public function findOrCreateUserFromGoogle(GoogleUser $googleUser): User
    {
        $email = $googleUser->getEmail();
        $googleId = $googleUser->getId();

        if (!$email) {
            throw new \Exception('Google account does not have an email address.');
        }

        // Check by Google ID
        $existingUser = $this->entityManager->getRepository(User::class)
            ->findOneBy(['googleId' => $googleId]);

        if ($existingUser) {
            $this->updateUserFromGoogle($existingUser, $googleUser);
            $this->entityManager->flush();
            return $existingUser;
        }

        // Check by email
        $existingUser = $this->entityManager->getRepository(User::class)
            ->findOneBy(['email' => $email]);

        if ($existingUser) {
            // Link existing user to Google
            $existingUser->setGoogleId($googleId);
            $this->updateUserFromGoogle($existingUser, $googleUser);
            $this->entityManager->flush();
            return $existingUser;
        }

        // Create new user
        return $this->createUserFromGoogle($googleUser);
    }

    private function updateUserFromGoogle(User $user, GoogleUser $googleUser): void
    {
        if (!$user->getGivenName() && $googleUser->getFirstName()) {
            $user->setGivenName($googleUser->getFirstName());
        }
        if (!$user->getFamilyName() && $googleUser->getLastName()) {
            $user->setFamilyName($googleUser->getLastName());
        }
    }

    private function createUserFromGoogle(GoogleUser $googleUser): User
    {
        $user = new User();
        $user->setEmail($googleUser->getEmail());
        $user->setGivenName($googleUser->getFirstName() ?? $googleUser->getName());
        $user->setFamilyName($googleUser->getLastName() ?? '');
        $user->setGoogleId($googleUser->getId());
        $user->setActive(true);
        $user->setRoles(['ROLE_USER']);
        $user->setCreatedOn(new \DateTime());

        // Set avatar if available
        $avatarUrl = $googleUser->getAvatar();
        if ($avatarUrl) {
            $user->setAvatar($avatarUrl);
        }

        // Generate random password
        $randomPassword = bin2hex(random_bytes(16));
        $hashedPassword = $this->passwordHasher->hashPassword($user, $randomPassword);
        $user->setPassword($hashedPassword);

        $this->entityManager->persist($user);
        $this->entityManager->flush();

        return $user;
    }
}
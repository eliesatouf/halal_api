<?php
// src/State/PasswordResetRequestProcessor.php

namespace App\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\Entity\PasswordResetRequest;
use App\Entity\User;
use App\Service\EmailService;
use App\Service\SettingsService;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;

final class PasswordResetRequestProcessor implements ProcessorInterface
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly EmailService $emailService,
        private readonly LoggerInterface $logger,
        private readonly SettingsService $settingsService,
    ) {}

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): mixed
    {
        if (!$data instanceof PasswordResetRequest) {
            throw new \InvalidArgumentException('Expected PasswordResetRequest');
        }

        $email = $data->getEmail();

        // Same response whether the user exists or not (no enumeration)
        $safeResponse = new JsonResponse([
            'success' => true,
            'message' => 'If the email exists, a reset link has been sent',
        ], 201);

        $user = $this->entityManager->getRepository(User::class)
            ->findOneBy(['email' => $email]);

        if (!$user) {
            $this->logger->info('Password reset requested for non-existent email', ['email' => $email]);
            return $safeResponse;
        }

        // 1. Send the email FIRST — if it fails, no orphan token is created
        try {
            $frontendUrl = $this->settingsService->get('FRONTEND_URL');
            if (!$frontendUrl) {
                throw new \RuntimeException('FRONTEND_URL setting is missing');
            }

            // Route staff/admin users to the admin reset page; public users to the public one
            $isStaff = in_array('ROLE_STAFF', $user->getRoles(), true)
                    || in_array('ROLE_ADMIN', $user->getRoles(), true);
            $resetPath = $isStaff ? '/admin/reset-password' : '/reset-password';
            $resetUrl = rtrim($frontendUrl, '/') . $resetPath . '?token=' . $data->getToken();
            
            $appName = $this->settingsService->get('APP_NAME') ?? 'Makati Halal Expo 2026';

            $this->emailService->sendMail(
                $user->getEmail(),
                'Password Reset Request — ' . $appName,
                'email/password_reset.html.twig',
                [
                    'user' => $user,
                    'resetToken' => $data->getToken(),
                    'resetUrl' => $resetUrl,
                    'expiresAt' => $data->getExpiresAt(),
                    'appName' => $appName,
                ]
            );
        } catch (\Throwable $e) {
            $this->logger->error('Password reset email send failed', [
                'email' => $email,
                'error' => $e->getMessage(),
            ]);
            return new JsonResponse([
                'success' => false,
                'message' => 'Failed to send reset email. Please try again.',
            ], 500);
        }

        // 2. Invalidate any prior unused tokens for this email (only latest should work)
        $this->entityManager->createQueryBuilder()
            ->update(PasswordResetRequest::class, 'r')
            ->set('r.isUsed', true)
            ->where('r.email = :email')
            ->andWhere('r.isUsed = false')
            ->setParameter('email', $email)
            ->getQuery()
            ->execute();

        // 3. Persist the new token
        $this->entityManager->persist($data);
        $this->entityManager->flush();

        return $safeResponse;
    }
}
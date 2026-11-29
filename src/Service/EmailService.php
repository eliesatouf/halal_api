<?php
// src/Service/EmailService.php

namespace App\Service;

use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Email;
use Symfony\Bridge\Twig\Mime\TemplatedEmail;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

class EmailService
{
    public function __construct(
        private MailerInterface $mailer,
        private SettingsService $settingsService,
    ) {}

    public function sendMail(
            string $mailTo,
            string $subject,
            string $template,
            array $context = []
        ): void {
        $contactEmail   = $this->settingsService->get('CONTACT_EMAIL');
        $contactCCEmail = $this->settingsService->get('CONTACT_CC_EMAIL');

        if (!$contactEmail) {
            throw new \RuntimeException('Missing CONTACT_EMAIL setting');
        }

        if (!$mailTo) {
            throw new \InvalidArgumentException('Missing recipient email');
        }

        $email = (new TemplatedEmail())
            ->from($contactEmail)
            ->to($mailTo)
            ->subject($subject)
            ->htmlTemplate($template)
            ->context($context);

        if ($contactCCEmail && $contactCCEmail !== $mailTo) {
            $email->cc($contactCCEmail);
        }

        $email->getHeaders()
            ->addTextHeader('X-Auto-Response-Suppress', 'OOF, DR, RN, NRN, AutoReply');

        $this->mailer->send($email);
    }
}
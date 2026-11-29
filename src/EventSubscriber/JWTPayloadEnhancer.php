<?php
// src/EventSubscriber/JWTPayloadEnhancer.php

namespace App\EventSubscriber;

use App\Entity\User;
use Lexik\Bundle\JWTAuthenticationBundle\Event\JWTCreatedEvent;

class JWTPayloadEnhancer
{
    public function onJWTCreated(JWTCreatedEvent $event): void
    {
        $user = $event->getUser();
        if (!$user instanceof User) {
            return;
        }

        $payload = $event->getData();
        $payload['username'] = $user->getUserIdentifier();
        $payload['roles'] = $user->getRoles();
        $payload['givenName'] = $user->getGivenName();
        $payload['familyName'] = $user->getFamilyName();

        $event->setData($payload);
    }
}
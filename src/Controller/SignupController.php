<?php
// src/Controller/SignupController.php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\HttpFoundation\Request;
use App\Entity\User;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

final class SignupController extends AbstractController
{
    #[Route('/signup', name: 'app_signup')]
    public function index(
        #[CurrentUser] ?User $user,
        Request $request,
        EntityManagerInterface $entityManager,
        UserPasswordHasherInterface $passwordHasher,
    ): JsonResponse {
        $givenName = $request->getPayload()->get('givenName');
        $email = strtolower($request->getPayload()->get('email') ?? '');
        $password = $request->getPayload()->get('password');
        $telephone = $request->getPayload()->get('telephone');

        $emailCheck = $entityManager->getRepository(User::class)
            ->findOneBy(['email' => $email]) !== null;
        $telephoneCheck = $telephone
            ? $entityManager->getRepository(User::class)
                ->findOneBy(['telephone' => $telephone]) !== null
            : false;

        if ($emailCheck || $telephoneCheck) {
            return $this->json([
                'data' => ['status' => 1, 'message' => 'The user ' . $email . ' is already registered'],
            ]);
        }

        $user = new User();
        $user->setEmail($email);
        $user->setGivenName($givenName);
        $user->setPassword($passwordHasher->hashPassword($user, $password));
        $user->setTelephone($telephone);
        $user->setActive(true);
        $user->setCreatedOn(new \DateTime());

        $entityManager->persist($user);
        $entityManager->flush();

        return $this->json(['data' => 'created successfully']);
    }
}
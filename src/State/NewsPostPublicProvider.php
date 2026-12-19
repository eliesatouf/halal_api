<?php
// src/State/NewsPostPublicProvider.php

namespace App\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use App\Repository\NewsPostRepository;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class NewsPostPublicProvider implements ProviderInterface
{
    public function __construct(
        private NewsPostRepository $repo,
    ) {}

    public function provide(Operation $operation, array $uriVariables = [], array $context = []): ?object
    {
        $slug = $uriVariables['slug'] ?? null;
        if (!$slug) {
            return null;
        }

        $post = $this->repo->findPublishedBySlug($slug);
        if (!$post) {
            throw new NotFoundHttpException('News post not found');
        }

        return $post;
    }
}
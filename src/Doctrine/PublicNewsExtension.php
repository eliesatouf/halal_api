<?php
// src/Doctrine/PublicNewsExtension.php

namespace App\Doctrine;

use ApiPlatform\Doctrine\Orm\Extension\QueryCollectionExtensionInterface;
use ApiPlatform\Doctrine\Orm\Extension\QueryItemExtensionInterface;
use ApiPlatform\Doctrine\Orm\Util\QueryNameGeneratorInterface;
use ApiPlatform\Metadata\Operation;
use App\Entity\NewsPost;
use Doctrine\ORM\QueryBuilder;

class PublicNewsExtension implements QueryCollectionExtensionInterface, QueryItemExtensionInterface
{
    public function applyToCollection(
        QueryBuilder $queryBuilder,
        QueryNameGeneratorInterface $queryNameGenerator,
        string $resourceClass,
        ?Operation $operation = null,
        array $context = []
    ): void {
        if ($resourceClass !== NewsPost::class) {
            return;
        }

        $uriTemplate = $operation?->getUriTemplate() ?? '';
        if (!str_contains($uriTemplate, '/public/news')) {
            return;
        }

        $alias = $queryBuilder->getRootAliases()[0];
        $queryBuilder->andWhere("$alias.published = :news_published")
            ->setParameter('news_published', true);
    }

    public function applyToItem(
        QueryBuilder $queryBuilder,
        QueryNameGeneratorInterface $queryNameGenerator,
        string $resourceClass,
        array $identifiers,
        ?Operation $operation = null,
        array $context = []
    ): void {
        if ($resourceClass !== NewsPost::class) {
            return;
        }

        $uriTemplate = $operation?->getUriTemplate() ?? '';
        if (!str_contains($uriTemplate, '/public/news')) {
            return;
        }

        $alias = $queryBuilder->getRootAliases()[0];
        $queryBuilder->andWhere("$alias.published = :news_published")
            ->setParameter('news_published', true);
    }
}
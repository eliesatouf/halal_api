<?php
// src/Doctrine/PublicExhibitorExtension.php

namespace App\Doctrine;

use ApiPlatform\Doctrine\Orm\Extension\QueryCollectionExtensionInterface;
use ApiPlatform\Doctrine\Orm\Util\QueryNameGeneratorInterface;
use ApiPlatform\Metadata\Operation;
use App\Entity\Exhibitor;
use Doctrine\ORM\QueryBuilder;

class PublicExhibitorExtension implements QueryCollectionExtensionInterface
{
    public function applyToCollection(
        QueryBuilder $queryBuilder,
        QueryNameGeneratorInterface $queryNameGenerator,
        string $resourceClass,
        ?Operation $operation = null,
        array $context = []
    ): void {
        if ($resourceClass !== Exhibitor::class) {
            return;
        }

        // Only apply to the public listing
        $uriTemplate = $operation?->getUriTemplate() ?? '';
        if (!str_contains($uriTemplate, '/public/exhibitors')) {
            return;
        }

        $alias = $queryBuilder->getRootAliases()[0];
        $queryBuilder
            ->andWhere("$alias.status IN (:public_exhibitor_statuses)")
            ->setParameter('public_exhibitor_statuses', [
                Exhibitor::STATUS_CONFIRMED,
                Exhibitor::STATUS_PAID,
            ]);
    }
}
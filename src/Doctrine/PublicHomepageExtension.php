<?php
// src/Doctrine/PublicHomepageExtension.php

namespace App\Doctrine;

use ApiPlatform\Doctrine\Orm\Extension\QueryCollectionExtensionInterface;
use ApiPlatform\Doctrine\Orm\Util\QueryNameGeneratorInterface;
use ApiPlatform\Metadata\Operation;
use App\Entity\HomepageBlock;
use Doctrine\ORM\QueryBuilder;

class PublicHomepageExtension implements QueryCollectionExtensionInterface
{
    public function applyToCollection(
        QueryBuilder $queryBuilder,
        QueryNameGeneratorInterface $queryNameGenerator,
        string $resourceClass,
        ?Operation $operation = null,
        array $context = []
    ): void {
        if ($resourceClass !== HomepageBlock::class) {
            return;
        }

        $uriTemplate = $operation?->getUriTemplate() ?? '';
        if (!str_contains($uriTemplate, '/public/homepage')) {
            return;
        }

        $alias = $queryBuilder->getRootAliases()[0];
        $queryBuilder->andWhere("$alias.published = :homepage_published")
            ->setParameter('homepage_published', true);
    }
}
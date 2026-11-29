<?php
// src/Doctrine/PublicDirectoryExtension.php

namespace App\Doctrine;

use ApiPlatform\Doctrine\Orm\Extension\QueryCollectionExtensionInterface;
use ApiPlatform\Doctrine\Orm\Util\QueryNameGeneratorInterface;
use ApiPlatform\Metadata\Operation;
use App\Entity\DirectoryEntry;
use Doctrine\ORM\QueryBuilder;

class PublicDirectoryExtension implements QueryCollectionExtensionInterface
{
    public function applyToCollection(
        QueryBuilder $queryBuilder,
        QueryNameGeneratorInterface $queryNameGenerator,
        string $resourceClass,
        ?Operation $operation = null,
        array $context = []
    ): void {
        if ($resourceClass !== DirectoryEntry::class) {
            return;
        }

        // Only apply to the public listing
        $uriTemplate = $operation?->getUriTemplate() ?? '';
        if (!str_contains($uriTemplate, '/public/directory')) {
            return;
        }

        $alias = $queryBuilder->getRootAliases()[0];
        $queryBuilder->andWhere("$alias.published = :directory_published")
            ->setParameter('directory_published', true);
    }
}
<?php
// src/Doctrine/SoftDeleteExtension.php

namespace App\Doctrine;

use ApiPlatform\Doctrine\Orm\Extension\QueryCollectionExtensionInterface;
use ApiPlatform\Doctrine\Orm\Extension\QueryItemExtensionInterface;
use ApiPlatform\Doctrine\Orm\Util\QueryNameGeneratorInterface;
use ApiPlatform\Metadata\Operation;
use App\Entity\Inquiry;
use Doctrine\ORM\QueryBuilder;
use Symfony\Component\HttpFoundation\RequestStack;

class SoftDeleteExtension implements QueryCollectionExtensionInterface, QueryItemExtensionInterface
{
    public function __construct(private RequestStack $requestStack) {}

    public function applyToCollection(
        QueryBuilder $queryBuilder,
        QueryNameGeneratorInterface $queryNameGenerator,
        string $resourceClass,
        ?Operation $operation = null,
        array $context = []
    ): void {
        if ($resourceClass !== Inquiry::class) {
            return;
        }

        $request = $this->requestStack->getCurrentRequest();
        $alias = $queryBuilder->getRootAliases()[0];

        $deleted = $request?->query->get('deleted');

        if ($deleted === 'true' || $deleted === '1') {
            // Show ONLY deleted
            $queryBuilder->andWhere("$alias.deletedAt IS NOT NULL");
        } elseif ($deleted === 'all') {
            // Show ALL (deleted + non-deleted) — for admin auditing
            // No filter
        } else {
            // Default: hide deleted
            $queryBuilder->andWhere("$alias.deletedAt IS NULL");
        }
    }

    public function applyToItem(
        QueryBuilder $queryBuilder,
        QueryNameGeneratorInterface $queryNameGenerator,
        string $resourceClass,
        array $identifiers,
        ?Operation $operation = null,
        array $context = []
    ): void {
        if ($resourceClass !== Inquiry::class) {
            return;
        }

        // Skip filtering for restore and hard-delete operations
        $operationName = $operation?->getName() ?? '';
        $uriTemplate = $operation?->getUriTemplate() ?? '';

        if (str_contains($operationName, 'restore')
            || str_contains($uriTemplate, 'restore')) {
            return;
        }

        // For DELETE, only skip if ?hard=true (hard delete needs to find the row even if already soft-deleted)
        if ($operation instanceof \ApiPlatform\Metadata\Delete) {
            $request = $this->requestStack->getCurrentRequest();
            if ($request?->query->getBoolean('hard', false)) {
                return;
            }
        }

        $alias = $queryBuilder->getRootAliases()[0];
        $queryBuilder->andWhere("$alias.deletedAt IS NULL");
    }
}
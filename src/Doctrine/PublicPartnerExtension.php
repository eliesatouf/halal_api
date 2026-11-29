<?php
// src/Doctrine/PublicPartnerExtension.php

namespace App\Doctrine;

use ApiPlatform\Doctrine\Orm\Extension\QueryCollectionExtensionInterface;
use ApiPlatform\Doctrine\Orm\Util\QueryNameGeneratorInterface;
use ApiPlatform\Metadata\Operation;
use App\Entity\Partner;
use Doctrine\ORM\QueryBuilder;

class PublicPartnerExtension implements QueryCollectionExtensionInterface
{
    public function applyToCollection(
        QueryBuilder $queryBuilder,
        QueryNameGeneratorInterface $queryNameGenerator,
        string $resourceClass,
        ?Operation $operation = null,
        array $context = []
    ): void {
        if ($resourceClass !== Partner::class) {
            return;
        }

        // Only apply to the public listing operation
        if ($operation?->getName() !== 'api_partners_get_collection_public') {
            // Fallback: match by uriTemplate
            $uriTemplate = $operation?->getUriTemplate() ?? '';
            if (!str_contains($uriTemplate, '/public/partners')) {
                return;
            }
        }

        $alias = $queryBuilder->getRootAliases()[0];
        $queryBuilder->andWhere("$alias.status = :public_partner_status")
            ->setParameter('public_partner_status', Partner::STATUS_CONFIRMED);
    }
}
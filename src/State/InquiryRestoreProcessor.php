<?php
// src/State/InquiryRestoreProcessor.php

namespace App\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\Entity\Inquiry;
use Doctrine\ORM\EntityManagerInterface;

class InquiryRestoreProcessor implements ProcessorInterface
{
    public function __construct(private EntityManagerInterface $em) {}

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): Inquiry
    {
        if (!$data instanceof Inquiry) {
            throw new \InvalidArgumentException('Expected Inquiry');
        }

        $data->restore();
        $this->em->flush();

        return $data;
    }
}
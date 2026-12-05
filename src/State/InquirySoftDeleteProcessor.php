<?php
namespace App\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\Entity\Inquiry;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\RequestStack;

class InquirySoftDeleteProcessor implements ProcessorInterface
{
    public function __construct(
        private EntityManagerInterface $em,
        private RequestStack $requestStack,
    ) {}

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): void
    {
        if (!$data instanceof Inquiry) {
            return;
        }

        $request = $this->requestStack->getCurrentRequest();
        $hard = $request?->query->getBoolean('hard', false);

        if ($hard) {
            $this->em->remove($data);
        } else {
            $data->softDelete();
        }

        $this->em->flush();
    }
}
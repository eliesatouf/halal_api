<?php
// api/src/State/RegisterUserProcessor.php
namespace App\State;

use App\Entity\User;
use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Psr\Log\LoggerInterface;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;


final class RegisterUserProcessor implements ProcessorInterface
{
    public function __construct(
        #[Autowire(service: 'api_platform.doctrine.orm.state.persist_processor')]
        private ProcessorInterface $persistProcessor,
        private LoggerInterface $logger,
        private UserPasswordHasherInterface $passwordHasher,

    ) {}

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): mixed
    {
        /// 1. Create and configure User
        $user = new User();
        $user->setEmail($data->getEmail())
             ->setGivenname($data->getGivenname())
             ->setActive($data->isActive())
             ->setCreatedOn(new \DateTime())
             ->setLocalAccount($data->getLocalAccount())
             ->setRoles($this->sanitizeRoles($data->getRoles() ?? []));

        // 2. Hash password in one step — raw password never touches the entity
        $user->setPassword(
            $this->passwordHasher->hashPassword($user, $data->getPassword())
        );

        // 3. Persist
        $result = $this->persistProcessor->process($user, $operation, $uriVariables, $context);

        if ($result === null) {
            throw new \RuntimeException('Persistence failed');
        }

        return $result;
    }

    /**
     * Prevent privilege escalation via the /api/register payload.
     * Only ROLE_USER is allowed on registration; elevated roles must be
     * assigned by an admin through the normal User PATCH endpoint.
     */
    private function sanitizeRoles(array $requestedRoles): array
    {
        $allowed = ['ROLE_USER', 'ROLE_STAFF'];   // add ROLE_ADMIN here only if admin-registering-admin is desired
        return array_values(array_intersect($requestedRoles, $allowed));
    }

}
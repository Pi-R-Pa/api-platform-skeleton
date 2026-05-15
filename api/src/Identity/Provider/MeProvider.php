<?php

declare(strict_types=1);

namespace App\Identity\Provider;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use App\Identity\Repository\UserRepositoryInterface;
use App\Identity\Resource\MeOutput;
use App\Identity\ValueObject\UserId;
use InvalidArgumentException;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpKernel\Exception\UnauthorizedHttpException;

/**
 * @implements ProviderInterface<MeOutput>
 */
final class MeProvider implements ProviderInterface
{
    public function __construct(
        private readonly Security $security,
        private readonly UserRepositoryInterface $userRepository,
    ) {
    }

    public function provide(Operation $operation, array $uriVariables = [], array $context = []): MeOutput
    {
        $authenticatedUser = $this->security->getUser();

        if (null === $authenticatedUser) {
            throw new UnauthorizedHttpException('Bearer', 'Authentication required.');
        }

        try {
            $user = $this->userRepository->findByUuid(
                UserId::fromString($authenticatedUser->getUserIdentifier()),
            );
        } catch (InvalidArgumentException) {
            $user = null;
        }

        if (null === $user) {
            throw new UnauthorizedHttpException('Bearer', 'User not found.');
        }

        $output                  = new MeOutput();
        $output->uuid            = $user->getUuid()->toString();
        $output->email           = $user->getEmail()->toString();
        $output->emailVerified   = $user->isEmailVerified();
        $output->googleLinked    = null !== $user->getGoogleId() ? 'linked' : null;
        $output->microsoftLinked = null !== $user->getMicrosoftId() ? 'linked' : null;

        return $output;
    }
}

<?php

namespace App\Security;

use App\Entity\User;
use App\Enum\StatutUser;
use Symfony\Component\Security\Core\Exception\CustomUserMessageAccountStatusException;
use Symfony\Component\Security\Core\User\UserCheckerInterface;
use Symfony\Component\Security\Core\User\UserInterface;

/** Bloque la connexion des comptes refusés, suspendus ou supprimés. */
final class UserChecker implements UserCheckerInterface
{
    public function checkPreAuth(UserInterface $user): void
    {
        if (!$user instanceof User) {
            return;
        }
        if ($user->isDeleted()) {
            throw new CustomUserMessageAccountStatusException('Ce compte a été supprimé.');
        }
        if (StatutUser::REFUSE === $user->getStatut()) {
            throw new CustomUserMessageAccountStatusException('Votre demande d\'inscription a été refusée.');
        }
        if (StatutUser::SUSPENDU === $user->getStatut()) {
            throw new CustomUserMessageAccountStatusException('Ce compte est suspendu.');
        }
    }

    public function checkPostAuth(UserInterface $user): void
    {
    }
}

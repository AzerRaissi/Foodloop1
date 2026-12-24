<?php

namespace App\Security;

use App\Entity\Offre;
use App\Entity\User;
use App\Enum\StatutOffre;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

/**
 * RG3 : seul le propriétaire peut modifier / supprimer son offre.
 * RG7 : une offre réservée (ou clôturée) ne peut plus être modifiée.
 *
 * @extends Voter<string, Offre>
 */
final class OffreVoter extends Voter
{
    public const EDIT = 'OFFRE_EDIT';
    public const DELETE = 'OFFRE_DELETE';
    public const DUPLICATE = 'OFFRE_DUPLICATE';

    protected function supports(string $attribute, mixed $subject): bool
    {
        return $subject instanceof Offre && \in_array($attribute, [self::EDIT, self::DELETE, self::DUPLICATE], true);
    }

    protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token): bool
    {
        $user = $token->getUser();
        if (!$user instanceof User) {
            return false;
        }
        /** @var Offre $offre */
        $offre = $subject;

        if ($offre->getEtablissement()?->getUser() !== $user || $offre->isDeleted()) {
            return false;
        }

        return match ($attribute) {
            self::DUPLICATE => true,
            default => StatutOffre::DISPONIBLE === $offre->getStatut(),
        };
    }
}

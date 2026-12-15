<?php

declare(strict_types=1);

namespace App\Security\Voter;

use Jul6Art\AuthBundle\Entity\User;
use Jul6Art\CoreBundle\Security\Voter\AbstractVoter;
use Override;
use Symfony\Component\Security\Core\User\UserInterface;

/**
 * Décisions d'accès portant sur un compte.
 *
 * Un attribut par action exposée : c'est ce vocabulaire que citent les
 * contrôleurs et les gabarits, jamais un rôle. Les cinq attributs sont déclarés
 * même si le projet n'expose pas encore toutes les actions — une nouvelle route
 * nomme un attribut existant plutôt que d'en inventer un.
 *
 * Un compte en sujet — ou, pour la liste et la création, la CLASSE `User` : c'est ce
 * qu'EasyAdmin passe aux actions sans ligne (INDEX, NEW). Sans les deux surcharges en bas de
 * classe, le voter s'abstenait sur une chaîne, et l'administrateur recevait 403 sur sa propre
 * liste de comptes (trouvé le 2026-12-15 en générant un CRUD avec jul6art/crud-bundle).
 *
 * @extends AbstractVoter<string, User|string|null>
 */
final class UserVoter extends AbstractVoter
{
    public const string LIST = 'USER_LIST';

    public const string VIEW = 'USER_VIEW';

    public const string CREATE = 'USER_CREATE';

    public const string EDIT = 'USER_EDIT';

    public const string DELETE = 'USER_DELETE';

    /**
     * EasyAdmin passe la classe de l'entité, et non une ligne, pour INDEX et NEW.
     */
    #[Override]
    public function supportsType(string $subjectType): bool
    {
        return 'string' === $subjectType || parent::supportsType($subjectType);
    }

    protected function attributes(): array
    {
        return [self::LIST, self::VIEW, self::CREATE, self::EDIT, self::DELETE];
    }

    protected function subjects(): array
    {
        return [User::class];
    }

    protected function decide(string $attribute, mixed $subject, UserInterface $user): bool
    {
        $isAdmin = $this->hasRole(User::ROLE_ADMIN);

        return match ($attribute) {
            // Parcourir l'annuaire et créer un compte : l'administration.
            self::LIST, self::CREATE => $isAdmin,
            // Sa propre fiche, ou n'importe laquelle pour un administrateur.
            self::VIEW, self::EDIT => $isAdmin || $this->isSelf($subject, $user),
            // On ne supprime pas le compte avec lequel on est connecté : la
            // règle vit ici, pas dans le contrôleur ni dans le gabarit.
            self::DELETE => $isAdmin && $subject instanceof User && !$this->isSelf($subject, $user),
            default => false,
        };
    }

    #[Override]
    protected function supportsSubject(mixed $subject): bool
    {
        return User::class === $subject || parent::supportsSubject($subject);
    }

    private function isSelf(mixed $subject, UserInterface $user): bool
    {
        return $subject instanceof User && $subject->getUserIdentifier() === $user->getUserIdentifier();
    }
}

<?php

declare(strict_types=1);

namespace App\Form;

use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Form\FormInterface;

/**
 * Un formulaire refusé a pourtant écrit dans l'entité qu'il édite : gérée par Doctrine, elle garderait ces valeurs pour
 * le reste de la requête. Le compte édité peut être celui de la personne connectée — une adresse effacée devenait son
 * identité, `getUserIdentifier()` levait et la page d'erreur répondait 500.
 *
 * `revert()` rend à l'entité son état enregistré ; le formulaire garde les valeurs soumises et ses erreurs. Un service,
 * parce qu'un contrôleur ne touche pas à l'EntityManager (`phpstan.dist.neon`).
 */
final readonly class RefusedSubmission
{
    public function __construct(private EntityManagerInterface $entityManager)
    {
    }

    /** @param FormInterface<mixed> $form */
    public function revert(FormInterface $form, object $entity): void
    {
        if ($form->isSubmitted() && !$form->isValid() && $this->entityManager->contains($entity)) {
            $this->entityManager->refresh($entity);
        }
    }
}

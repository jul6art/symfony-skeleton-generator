<?php

declare(strict_types=1);

namespace App\Form;

use App\Entity\User;
use Jul6Art\UiBundle\Form\Type\CustomPasswordType;
use Override;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\RepeatedType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Security\Core\Validator\Constraints as SecurityAssert;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Changement de son propre mot de passe.
 *
 * ⚠️ L'ancien mot de passe est exigé et vérifié par `UserPassword` — pas par courtoisie : sans lui,
 * une session volée suffit à s'approprier définitivement le compte.
 *
 * @extends AbstractType<array{currentPassword: string, plainPassword: string}>
 */
final class ChangePasswordFormType extends AbstractType
{
    #[Override]
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            // `autocomplete` : le navigateur sait quel champ attend le mot de passe actuel et lesquels un nouveau — un
            // gestionnaire de mots de passe ne propose plus l'ancien dans « Nouveau ».
            ->add('currentPassword', CustomPasswordType::class, [
                'label' => 'security.change_password.current',
                'attr' => ['autocomplete' => 'current-password'],
                'mapped' => false,
                // `Sequentially` : `UserPassword` ne juge que ce qui a été tapé. Ensemble, un champ vide recevait aussi
                // « ne correspond pas à votre mot de passe actuel » — deux messages pour une seule faute.
                'constraints' => [
                    new Assert\Sequentially([
                        new Assert\NotBlank(message: 'password.not_blank'),
                        new SecurityAssert\UserPassword(message: 'password.current_invalid'),
                    ]),
                ],
            ])
            ->add('plainPassword', RepeatedType::class, [
                'type' => CustomPasswordType::class,
                'invalid_message' => 'password.mismatch',
                'first_options' => ['label' => 'security.change_password.new', 'attr' => ['autocomplete' => 'new-password']],
                'second_options' => ['label' => 'security.change_password.confirm', 'attr' => ['autocomplete' => 'new-password']],
                'constraints' => [
                    new Assert\NotBlank(message: 'password.not_blank'),
                    new Assert\Length(min: 12, max: 4096, minMessage: 'password.too_short'),
                ],
            ]);
    }

    #[Override]
    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver
            ->setDefaults(['translation_domain' => 'security'])
            ->setRequired('current_user')
            ->setAllowedTypes('current_user', User::class);
    }
}

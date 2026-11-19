<?php

namespace App\Form;

use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\PasswordType;
use Symfony\Component\Form\Extension\Core\Type\RepeatedType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Security\Core\Validator\Constraints\UserPassword;
use Symfony\Component\Validator\Constraints as Assert;

final class ChangePasswordType extends AbstractType
{
    public function buildForm(
        FormBuilderInterface $builder,
        array $options
    ): void {
        $builder
            ->add('currentPassword', PasswordType::class, [
                'label' => 'Mot de passe actuel',
                'attr' => [
                    'autocomplete' => 'current-password',
                    'class' => 'input input-bordered w-full',
                ],
                'constraints' => [
                    new Assert\NotBlank(
                        message: 'Saisissez votre mot de passe actuel.'
                    ),
                    new UserPassword(
                        message: 'Le mot de passe actuel est incorrect.'
                    ),
                ],
            ])
            ->add('newPassword', RepeatedType::class, [
                'type' => PasswordType::class,
                'invalid_message' => 'Les deux mots de passe doivent être identiques.',
                'options' => [
                    'attr' => [
                        'autocomplete' => 'new-password',
                        'class' => 'input input-bordered w-full',
                        'minlength' => 10,
                    ],
                ],
                'first_options' => [
                    'label' => 'Nouveau mot de passe',
                    'help' => 'Entrez aux moins 10 caractères. avec au moins une majuscule, un chiffre et un caractère spécial.',
                ],
                'second_options' => [
                    'label' => 'Confirmer le nouveau mot de passe',
                ],
                'constraints' => [
                    new Assert\NotBlank(
                        message: 'Saisissez un nouveau mot de passe.'
                    ),
                    new Assert\Length(
                        min: 10,
                        minMessage: 'Utilisez au moins {{ limit }} caractères.',
                    ),
                    new Assert\Regex(
                        pattern: '/[A-Z]/',
                        message: 'Ajoutez au moins une lettre majuscule (A à Z).'
                    ),
                    new Assert\Regex(
                        pattern: '/[0-9]/',
                        message: 'Ajoutez au moins un chiffre.'
                    ),
                    new Assert\Regex(
                        pattern: '/[^\p{L}\p{N}\s]/u',
                        message: 'Ajoutez au moins un caractère spécial, par exemple !, @, # ou %.'
                    ),
                    new Assert\Regex(
                        pattern: '/[^\S+$]/',
                        message: 'Le mot de passe ne peut pas contenir d’espaces.'
                    ),
                ],
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => null,
            'csrf_protection' => true,
            'csrf_token_id' => 'change_password',
        ]);
    }
}
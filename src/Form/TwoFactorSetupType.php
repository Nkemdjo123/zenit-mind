<?php

namespace App\Form;

use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\PasswordType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Security\Core\Validator\Constraints\UserPassword;
use Symfony\Component\Validator\Constraints as Assert;

final class TwoFactorSetupType extends AbstractType
{
    public function buildForm(
        FormBuilderInterface $builder,
        array $options,
    ): void {
        $builder
            ->add('currentPassword', PasswordType::class, [
                'label' => 'Votre mot de passe actuel',
                'mapped' => false,
                'attr' => [
                    'class' => 'input input-bordered w-full',
                    'autocomplete' => 'current-password',
                ],
                'constraints' => [
                    new Assert\NotBlank(
                        message: 'Saisissez votre mot de passe actuel.'
                    ),
                    new UserPassword(
                        message: 'Votre mot de passe actuel est incorrect.'
                    ),
                ],
            ])
            ->add('code', TextType::class, [
                'label' => 'Code de votre application',
                'mapped' => false,
                'attr' => [
                    'class' => 'input input-bordered w-full',
                    'inputmode' => 'numeric',
                    'autocomplete' => 'one-time-code',
                    'maxlength' => 6,
                    'pattern' => '[0-9]{6}',
                ],
                'constraints' => [
                    new Assert\NotBlank(
                        message: 'Saisissez le code de vérification.'
                    ),
                    new Assert\Regex(
                        pattern: '/\A[0-9]{6}\z/',
                        message: 'Le code doit contenir exactement six chiffres.'
                    ),
                ],
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'csrf_protection' => true,
            'csrf_token_id' => 'two_factor_setup',
        ]);
    }
}
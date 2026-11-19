<?php

namespace App\Form;

use App\Entity\User;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\EmailType;
use Symfony\Component\Form\Extension\Core\Type\PasswordType;
use Symfony\Component\Form\Extension\Core\Type\RepeatedType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints as Assert;

class RegistrationFormType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('firstName', TextType::class, [
                'label' => 'Prénom',
                'attr' => [
                    'class' => 'input input-bordered w-full',
                    'autocomplete' => 'given-name',
                    'maxlength' => 100,
                ],
                'constraints' => [
                    new Assert\NotBlank(message: 'Saisissez votre prénom.'),
                    new Assert\Length(max: 100),
                ],
            ])
            ->add('lastName', TextType::class, [
                'label' => 'Nom',
                'attr' => [
                    'class' => 'input input-bordered w-full',
                    'autocomplete' => 'family-name',
                    'maxlength' => 100,
                ],
                'constraints' => [
                    new Assert\NotBlank(message: 'Saisissez votre nom.'),
                    new Assert\Length(max: 100),
                ],
            ])
            ->add('email', EmailType::class, [
                'label' => 'Adresse e-mail',
                'attr' => [
                    'class' => 'input input-bordered w-full',
                    'autocomplete' => 'email',
                    'maxlength' => 180,
                ],
                'constraints' => [
                    new Assert\NotBlank(message: 'Saisissez votre adresse e-mail.'),
                    new Assert\Email(message: 'Saisissez une adresse e-mail valide.'),
                    new Assert\Length(max: 180),
                ],
            ])
            ->add('plainPassword', RepeatedType::class, [
                'type' => PasswordType::class,
                'mapped' => false,
                'invalid_message' => 'Les deux mots de passe doivent être identiques.',
                'options' => [
                    'attr' => [
                        'class' => 'input input-bordered w-full',
                        'autocomplete' => 'new-password',
                    ],
                ],
                'first_options' => [
                    'label' => 'Mot de passe',
                    'help' => 'Utilisez une phrase de mot de passe d’au moins 10 caractères,avec au moins une majuscule, un chiffre et un caractère spécial.',
                ],
                'second_options' => [
                    'label' => 'Confirmer le mot de passe',
                ],
                'constraints' => [
                    new Assert\NotBlank(message: 'Saisissez un mot de passe.'),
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
                ],
            ])
            ->add('agreeTerms', CheckboxType::class, [
                'label' => 'J’accepte les conditions d’utilisation',
                'mapped' => false,
                'attr' => ['class' => 'checkbox checkbox-primary'],
                'constraints' => [
                    new Assert\IsTrue(
                        message: 'Vous devez accepter les conditions d’utilisation.',
                    ),
                ],
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => User::class,
            'csrf_protection' => true,
            'csrf_token_id' => 'registration',
        ]);
    }
}
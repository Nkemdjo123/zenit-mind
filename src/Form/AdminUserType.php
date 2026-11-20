<?php

namespace App\Form;

use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\NotBlank;

final class AdminUserType extends AbstractType
{
    public function getParent(): string
    {
        return RegistrationFormType::class;
    }

    public function buildForm(
        FormBuilderInterface $builder,
        array $options
    ): void {
        $builder->remove('agreeTerms');

        $builder->add('role', ChoiceType::class, [
            'label' => 'Rôle du compte',
            'mapped' => false,
            'choices' => [
                'Apprenant' => 'ROLE_USER',
                'Formateur' => 'ROLE_TRAINER',
                'Administrateur' => 'ROLE_ADMIN',
            ],
            'data' => 'ROLE_USER',
            'invalid_message' => 'Choisissez un rôle valide.',
            'constraints' => [
                new NotBlank(message: 'Choisissez un rôle.'),
            ],
            'attr' => [
                'class' => 'select select-bordered w-full',
            ],
        ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'csrf_token_id' => 'admin_user_create',
        ]);
    }
}
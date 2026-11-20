<?php

namespace App\Form;

use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\NotBlank;

final class UserRoleType extends AbstractType
{
    public function buildForm(
        FormBuilderInterface $builder,
        array $options
    ): void {
        $builder->add('role', ChoiceType::class, [
            'label' => 'Rôle de l’utilisateur',
            'choices' => [
                'Apprenant' => 'ROLE_USER',
                'Formateur' => 'ROLE_TRAINER',
                'Administrateur' => 'ROLE_ADMIN',
            ],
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
            'data_class' => null,
            'csrf_protection' => true,
            'csrf_token_id' => 'user_role',
        ]);
    }
}
<?php

namespace App\Form;

use App\Entity\Level;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

final class LevelType extends AbstractType
{
    public function buildForm(
        FormBuilderInterface $builder,
        array $options
    ): void {
        $builder
            ->add('name', TextType::class, [
                'label' => 'Nom du niveau',
                'help' => 'Exemples : Débutant, Intermédiaire, Avancé.',
                'attr' => [
                    'maxlength' => 50,
                    'class' => 'input input-bordered w-full',
                ],
            ])
            ->add('prerequisite', TextareaType::class, [
                'label' => 'Prérequis',
                'help' => 'Si aucun prérequis n’est nécessaire, indiquez « Aucun prérequis ».',
                'attr' => [
                    'rows' => 5,
                    'maxlength' => 2000,
                    'class' => 'textarea textarea-bordered w-full',
                ],
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Level::class,
            'csrf_protection' => true,
            'csrf_token_id' => 'level_form',
        ]);
    }
}
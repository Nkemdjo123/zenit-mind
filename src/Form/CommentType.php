<?php

namespace App\Form;

use App\Entity\Comment;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

final class CommentType extends AbstractType
{
    public function buildForm(
        FormBuilderInterface $builder,
        array $options,
    ): void {
        $builder
            ->add('smallDescription', TextType::class, [
                'label' => 'Résumé de votre avis',
                'attr' => [
                    'class' => 'input input-bordered w-full',
                    'maxlength' => 255,
                    'placeholder' => 'Exemple : Une formation claire et pratique',
                ],
            ])
            ->add('fullDescription', TextareaType::class, [
                'label' => 'Votre avis détaillé',
                'attr' => [
                    'class' => 'textarea textarea-bordered w-full',
                    'rows' => 6,
                    'maxlength' => 2000,
                ],
            ])
            ->add('rating', ChoiceType::class, [
                'label' => 'Votre note',
                'placeholder' => 'Choisissez une note',
                'choices' => [
                    '1 étoile' => 1,
                    '2 étoiles' => 2,
                    '3 étoiles' => 3,
                    '4 étoiles' => 4,
                    '5 étoiles' => 5,
                ],
                'attr' => [
                    'class' => 'select select-bordered w-full',
                ],
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Comment::class,
            'csrf_protection' => true,
            'csrf_token_id' => 'comment_create',
        ]);
    }
}

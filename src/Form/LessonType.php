<?php

namespace App\Form;

use App\Entity\Lesson;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Form\Extension\Core\Type\FileType;

final class LessonType extends AbstractType
{
    public function buildForm(
        FormBuilderInterface $builder,
        array $options
    ): void {
        $builder
            ->add('title', TextType::class, [
                'label' => 'Titre de la leçon',
                'attr' => [
                    'maxlength' => 180,
                    'class' => 'input input-bordered w-full',
                ],
            ])
            ->add('content', TextareaType::class, [
                'label' => 'Contenu de la leçon',
                'attr' => [
                    'rows' => 12,
                    'maxlength' => 30000,
                    'class' => 'textarea textarea-bordered w-full',
                ],
                'required' => false,
                'help' => 'Facultatif si vous ajoutez un PDF.',
            ])
            ->add('documentFile', FileType::class, [
                'label' => 'Support de cours PDF',
                'required' => false,
                'help' => 'PDF de 2 Mo maximum. Vous pouvez fournir du texte et un PDF.',
                'attr' => [
                    'accept' => '.pdf,application/pdf',
                    'class' => 'file-input file-input-bordered w-full',
                ],
            ])
            ->add('position', IntegerType::class, [
                'label' => 'Position dans le module',
                'invalid_message' => 'Saisissez un nombre entier valide.',
                'attr' => [
                    'min' => 1,
                    'class' => 'input input-bordered w-full',
                ],
            ])
            ->add('durationMinutes', IntegerType::class, [
                'label' => 'Durée en minutes',
                'help' => 'Exemple : 30 pour une leçon de trente minutes.',
                'invalid_message' => 'Saisissez une durée entière en minutes.',
                'attr' => [
                    'min' => 1,
                    'class' => 'input input-bordered w-full',
                ],
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Lesson::class,
            'csrf_protection' => true,
            'csrf_token_id' => 'lesson_form',
        ]);
    }
}
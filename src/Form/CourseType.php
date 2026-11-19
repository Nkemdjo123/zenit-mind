<?php

namespace App\Form;

use App\Entity\Category;
use App\Entity\Course;
use App\Entity\Level;
use App\Entity\User;
use App\Repository\UserRepository;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\CallbackTransformer;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\MoneyType;
use Symfony\Component\Form\Extension\Core\Type\NumberType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

final class CourseType extends AbstractType
{
    public function __construct(
        private readonly UserRepository $userRepository,
    ) {
    }

    public function buildForm(
        FormBuilderInterface $builder,
        array $options
    ): void {
        $builder
            ->add('title', TextType::class, [
                'label' => 'Titre de la formation',
                'attr' => [
                    'maxlength' => 180,
                    'class' => 'input input-bordered w-full',
                ],
            ])
            ->add('description', TextareaType::class, [
                'label' => 'Description complète',
                'attr' => [
                    'rows' => 8,
                    'maxlength' => 10000,
                    'class' => 'textarea textarea-bordered w-full',
                ],
            ])
            ->add('category', EntityType::class, [
                'class' => Category::class,
                'choice_label' => 'name',
                'label' => 'Catégorie',
                'placeholder' => 'Choisissez une catégorie',
                'invalid_message' => 'Cette catégorie est invalide.',
                'attr' => [
                    'class' => 'select select-bordered w-full',
                ],
            ])
            ->add('level', EntityType::class, [
                'class' => Level::class,
                'choice_label' => 'name',
                'label' => 'Niveau',
                'placeholder' => 'Choisissez un niveau',
                'invalid_message' => 'Ce niveau est invalide.',
                'attr' => [
                    'class' => 'select select-bordered w-full',
                ],
            ])
            ->add('trainer', ChoiceType::class, [
                'label' => 'Formateur',
                'choices' => $this->userRepository->findAvailableTrainers(),
                'choice_label' => static fn (User $user): string =>
                    $user->getFirstName().' '.$user->getLastName(),
                'choice_value' => static fn (?User $user): string =>
                    $user !== null ? (string) $user->getId() : '',
                'choice_translation_domain' => false,
                'placeholder' => 'Choisissez un formateur',
                'invalid_message' => 'Choisissez un formateur actif et vérifié.',
                'attr' => [
                    'class' => 'select select-bordered w-full',
                ],
            ])
            ->add('priceInCents', MoneyType::class, [
                'label' => 'Prix en euros',
                'currency' => 'EUR',
                'divisor' => 100,
                'input' => 'integer',
                'scale' => 2,
                'html5' => true,
                'invalid_message' => 'Veuillez saisir un prix valide.',
                'attr' => [
                    'min' => 0,
                    'step' => '0.01',
                    'class' => 'input input-bordered w-full',
                ],
            ])
            ->add('durationMinutes', NumberType::class, [
                'label' => 'Durée en heures',
                'scale' => 2,
                'html5' => true,
                'help' => 'Exemple : 1,5 heure correspond à 1 h 30.',
                'invalid_message' => 'Veuillez saisir une durée valide.',
                'attr' => [
                    'min' => '0.25',
                    'step' => '0.25',
                    'class' => 'input input-bordered w-full',
                ],
            ])
            ->add('isPublished', CheckboxType::class, [
                'label' => 'Publier la formation',
                'required' => false,
                'help' => 'Une formation non publiée reste en brouillon.',
                'attr' => [
                    'class' => 'checkbox checkbox-primary',
                ],
            ]);

        $builder->get('durationMinutes')->addModelTransformer(
            new CallbackTransformer(
                static fn (?int $minutes): ?float =>
                    $minutes !== null ? $minutes / 60 : null,
                static fn (?float $hours): ?int =>
                    $hours !== null ? (int) round($hours * 60) : null,
            )
        );
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Course::class,
            'csrf_protection' => true,
            'csrf_token_id' => 'course_edit',
        ]);
    }
}
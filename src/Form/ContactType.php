<?php

namespace App\Form;

use App\Entity\User;
use App\Repository\UserRepository;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\EmailType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints as Assert;

final class ContactType extends AbstractType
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
            ->add('fullName', TextType::class, [
                'label' => 'Votre nom',
                'attr' => [
                    'autocomplete' => 'name',
                    'maxlength' => 150,
                    'class' => 'input input-bordered w-full',
                ],
                'constraints' => [
                    new Assert\NotBlank(
                        message: 'Veuillez saisir votre nom.'
                    ),
                    new Assert\Length(max: 150),
                ],
            ])
            ->add('email', EmailType::class, [
                'label' => 'Votre adresse e-mail',
                'attr' => [
                    'autocomplete' => 'email',
                    'maxlength' => 180,
                    'class' => 'input input-bordered w-full',
                ],
                'constraints' => [
                    new Assert\NotBlank(
                        message: 'Veuillez saisir votre adresse e-mail.'
                    ),
                    new Assert\Email(
                        message: 'Veuillez saisir une adresse e-mail valide.'
                    ),
                    new Assert\Length(max: 180),
                ],
            ])
            ->add('recipient', ChoiceType::class, [
                'label' => 'Administrateur à contacter',
                'placeholder' => 'Choisissez un destinataire',
                'choices' => $this->userRepository->findContactAdministrators(),
                'choice_label' => static fn (User $user): string =>
                    $user->getFirstName().' '.$user->getLastName(),
                'choice_value' => static fn (?User $user): string =>
                    $user !== null ? (string) $user->getId() : '',
                'choice_translation_domain' => false,
                'invalid_message' => 'Ce destinataire n’est pas disponible.',
                'attr' => [
                    'class' => 'select select-bordered w-full',
                ],
                'constraints' => [
                    new Assert\NotNull(
                        message: 'Choisissez un administrateur.'
                    ),
                ],
            ])
            ->add('subject', TextType::class, [
                'label' => 'Sujet',
                'attr' => [
                    'maxlength' => 180,
                    'class' => 'input input-bordered w-full',
                ],
                'constraints' => [
                    new Assert\NotBlank(
                        message: 'Veuillez préciser le sujet.'
                    ),
                    new Assert\Length(max: 180),
                    new Assert\Regex(
                        pattern: '/[\r\n]/',
                        match: false,
                        message: 'Le sujet doit tenir sur une seule ligne.'
                    ),
                ],
            ])
            ->add('message', TextareaType::class, [
                'label' => 'Votre message',
                'attr' => [
                    'rows' => 7,
                    'maxlength' => 5000,
                    'class' => 'textarea textarea-bordered w-full',
                ],
                'constraints' => [
                    new Assert\NotBlank(
                        message: 'Veuillez rédiger votre message.'
                    ),
                    new Assert\Length(
                        min: 10,
                        max: 5000,
                        minMessage: 'Votre message doit contenir au moins {{ limit }} caractères.',
                        maxMessage: 'Votre message ne peut pas dépasser {{ limit }} caractères.'
                    ),
                ],
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => null,
            'csrf_protection' => true,
            'csrf_token_id' => 'contact',
        ]);
    }
}
<?php

namespace App\Form;

use App\Entity\Module;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

final class ModuleType extends AbstractType
{
    public function buildForm(
        FormBuilderInterface $builder,
        array $options
    ): void {
        $builder
            ->add('title', TextType::class, [
                'label' => 'Titre du module',
                'attr' => [
                    'maxlength' => 180,
                    'class' => 'input input-bordered w-full',
                ],
            ])
            ->add('description', TextareaType::class, [
                'label' => 'Description',
                'required' => false,
                'attr' => [
                    'rows' => 5,
                    'maxlength' => 5000,
                    'class' => 'textarea textarea-bordered w-full',
                ],
            ])
            ->add('position', IntegerType::class, [
                'label' => 'Position dans la formation',
                'help' => 'Les modules sont affichés par position croissante.',
                'invalid_message' => 'Saisissez un nombre entier valide.',
                'attr' => [
                    'min' => 1,
                    'class' => 'input input-bordered w-full',
                ],
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Module::class,
            'csrf_protection' => true,
            'csrf_token_id' => 'module_form',
        ]);
    }
}

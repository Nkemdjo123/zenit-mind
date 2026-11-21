<?php

namespace App\Form;

use App\Entity\News;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

final class NewsType extends AbstractType
{
    public function buildForm(
        FormBuilderInterface $builder,
        array $options
    ): void {
        $builder
            ->add('name', TextType::class, [
                'label' => 'Titre de l’actualité',
                'attr' => [
                    'maxlength' => 180,
                    'class' => 'input input-bordered w-full',
                ],
            ])
            ->add('content', TextareaType::class, [
                'label' => 'Contenu',
                'attr' => [
                    'rows' => 12,
                    'maxlength' => 20000,
                    'class' => 'textarea textarea-bordered w-full',
                ],
            ])
            ->add('isPublished', CheckboxType::class, [
                'label' => 'Publier cette actualité',
                'required' => false,
                'help' => 'Une actualité non publiée reste accessible uniquement dans l’administration.',
                'attr' => [
                    'class' => 'checkbox checkbox-primary',
                ],
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => News::class,
            'csrf_protection' => true,
            'csrf_token_id' => 'news_form',
        ]);
    }
}
<?php

namespace App\Form;

use App\Entity\News;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\NotNull;
use Vich\UploaderBundle\Form\Type\VichImageType;

final class NewsImageType extends AbstractType
{
    public function buildForm(
        FormBuilderInterface $builder,
        array $options
    ): void {
        $builder->add('imageFile', VichImageType::class, [
            'label' => 'Image de l’actualité',
            'required' => true,
            'allow_delete' => false,
            'image_uri' => false,
            'download_uri' => false,
            'help' => 'JPEG, PNG ou WebP, maximum 2 Mo et 4096 × 4096 pixels.',
            'attr' => [
                'accept' => 'image/jpeg,image/png,image/webp',
                'class' => 'file-input file-input-bordered w-full',
            ],
            'constraints' => [
                new NotNull(
                    message: 'Veuillez sélectionner une image.'
                ),
            ],
        ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => News::class,
            'csrf_protection' => true,
            'csrf_token_id' => 'news_image',
        ]);
    }
}
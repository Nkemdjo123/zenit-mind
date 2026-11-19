<?php

namespace App\Form;

use App\Entity\Course;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\NotNull;
use Vich\UploaderBundle\Form\Type\VichFileType;

final class CourseProgramType extends AbstractType
{
    public function buildForm(
        FormBuilderInterface $builder,
        array $options
    ): void {
        $builder->add('programFile', VichFileType::class, [
            'label' => 'Programme de la formation',
            'required' => true,
            'allow_delete' => false,
            'download_uri' => false,
            'help' => 'Document PDF uniquement, de 2 Mo maximum. Le nouveau fichier remplacera le programme précédent.',
            'attr' => [
                'accept' => '.pdf,application/pdf',
                'class' => 'file-input file-input-bordered w-full',
            ],
            'constraints' => [
                new NotNull(
                    message: 'Veuillez sélectionner un programme PDF.'
                ),
            ],
        ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Course::class,
            'csrf_protection' => true,
            'csrf_token_id' => 'course_program',
        ]);
    }
}
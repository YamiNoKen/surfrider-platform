<?php

namespace App\Form;

use App\Validator\UploadConstraints;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\FileType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Validator\Constraints\Length;
use Symfony\Component\Validator\Constraints\NotNull;

class ApplicationType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('message', TextareaType::class, [
                'required' => false,
                'label' => 'What motivates you for this position?',
                'attr' => [
                    'rows' => 5,
                    'placeholder' => 'Tell the company why this internship interests you and what you bring to it.',
                ],
                'constraints' => [new Length(max: 2000)],
            ])
            ->add('cvFile', FileType::class, [
                'required' => false,
                'label' => 'CV (PDF, max 2 MB). Leave empty to use the CV from your profile.',
                'constraints' => [UploadConstraints::pdf()],
                'attr' => ['accept' => 'application/pdf'],
            ])
            ->add('letterFile', FileType::class, [
                'required' => true,
                'label' => 'Motivation letter (PDF, max 2 MB)',
                'constraints' => [
                    new NotNull(message: 'Upload your motivation letter (PDF).'),
                    UploadConstraints::pdf(),
                ],
                'attr' => ['accept' => 'application/pdf'],
            ]);
    }
}

<?php

namespace App\Form;

use App\Entity\StudentProfile;
use App\Validator\UploadConstraints;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\EmailType;
use Symfony\Component\Form\Extension\Core\Type\FileType;
use Symfony\Component\Form\Extension\Core\Type\TelType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class StudentProfileType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('firstName', TextType::class, ['label' => 'First name'])
            ->add('lastName', TextType::class, ['label' => 'Last name'])
            ->add('email', EmailType::class)
            ->add('phone', TelType::class, ['required' => false])
            ->add('address', TextType::class, ['required' => false])
            ->add('city', TextType::class, ['required' => false])
            ->add('university', TextType::class, ['required' => false])
            ->add('fieldOfStudy', TextType::class, ['required' => false, 'label' => 'Field of study'])
            ->add('studyLevel', ChoiceType::class, [
                'required' => false,
                'label' => 'Study level',
                'placeholder' => 'Choose...',
                'choices' => array_combine(StudentProfile::LEVELS, StudentProfile::LEVELS),
            ])
            ->add('bio', TextareaType::class, ['required' => false, 'attr' => ['rows' => 4]])
            ->add('photoFile', FileType::class, [
                'mapped' => false,
                'required' => false,
                'label' => 'Photo (JPG, PNG or WebP, max 3 MB)',
                'constraints' => [UploadConstraints::image()],
                'attr' => ['accept' => 'image/jpeg,image/png,image/webp'],
            ])
            ->add('cvFile', FileType::class, [
                'mapped' => false,
                'required' => false,
                'label' => 'Default CV (PDF, max 2 MB)',
                'constraints' => [UploadConstraints::pdf()],
                'attr' => ['accept' => 'application/pdf'],
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(['data_class' => StudentProfile::class]);
    }
}
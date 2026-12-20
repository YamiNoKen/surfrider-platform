<?php

namespace App\Form;

use App\Entity\Skill;
use App\Entity\StudentProfile;
use App\Repository\SkillRepository;
use App\Validator\UploadConstraints;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\EntityType;
use Symfony\Component\Form\Extension\Core\Type\FileType;
use Symfony\Component\Form\Extension\Core\Type\TelType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\Length;
use Symfony\Component\Validator\Constraints\NotBlank;

class StudentProfileType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('studentNumber', TextType::class, [
                'required' => true,
                'label' => 'Student number',
                'constraints' => [new NotBlank(message: 'Enter your student number.'), new Length(max: 30)],
            ])
            ->add('program', TextType::class, [
                'required' => true,
                'label' => 'Program',
                'constraints' => [new NotBlank(message: 'Enter your study program.'), new Length(max: 150)],
            ])
            ->add('promotion', TextType::class, [
                'required' => true,
                'label' => 'Promotion',
                'constraints' => [new NotBlank(message: 'Enter your promotion year.'), new Length(max: 50)],
            ])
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
            ->add('linkedin', TextType::class, [
                'required' => false,
                'label' => 'LinkedIn profile',
                'attr' => ['placeholder' => 'https://www.linkedin.com/in/your-profile'],
            ])
            ->add('github', TextType::class, [
                'required' => false,
                'label' => 'GitHub profile',
                'attr' => ['placeholder' => 'https://github.com/your-username'],
            ])
            ->add('skills', EntityType::class, [
                'class' => Skill::class,
                'choice_label' => 'name',
                'query_builder' => static fn (SkillRepository $skills) => $skills->createQueryBuilder('skill')->orderBy('skill.name', 'ASC'),
                'multiple' => true,
                'expanded' => false,
                'by_reference' => false,
                'required' => false,
                'label' => 'Skills',
                'attr' => ['class' => 'form-select'],
            ])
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

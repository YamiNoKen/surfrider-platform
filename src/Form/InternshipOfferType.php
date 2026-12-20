<?php

namespace App\Form;

use App\Entity\InternshipOffer;
use App\Entity\Skill;
use App\Repository\SkillRepository;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\DateType;
use Symfony\Component\Form\Extension\Core\Type\EntityType;
use Symfony\Component\Form\Extension\Core\Type\FileType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\File;

/**
 * The offer's company is not chosen here. The controller sets it to the representative's company.
 * The PDF catalog is removed with its own button, not with a field on this form.
 */
class InternshipOfferType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('title', TextType::class, [
                'attr' => ['placeholder' => 'e.g. Full-stack developer intern'],
            ])
            ->add('type', ChoiceType::class, [
                'choices' => [
                    'Initiation' => InternshipOffer::TYPE_INITIATION,
                    'PFE tech' => InternshipOffer::TYPE_PFE_TECH,
                    'PFE ing' => InternshipOffer::TYPE_PFE_ING,
                    'PFE perfectionnement' => InternshipOffer::TYPE_PFE_PERFECTIONNEMENT,
                ],
            ])
            ->add('city', TextType::class, [
                'attr' => ['placeholder' => 'e.g. Tunis'],
            ])
            ->add('startDate', DateType::class, [
                'widget' => 'single_text',
                'input' => 'datetime_immutable',
            ])
            ->add('endDate', DateType::class, [
                'widget' => 'single_text',
                'input' => 'datetime_immutable',
            ])
            ->add('durationWeeks', IntegerType::class, [
                'attr' => ['min' => 1],
            ])
            ->add('nbStudents', IntegerType::class, [
                'attr' => ['min' => 0],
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
                'help' => 'Choose skills from the administrator-managed catalog.',
            ])
            ->add('description', TextareaType::class, [
                'required' => false,
                'help' => 'Write a description, or upload a PDF catalog. You can use both.',
                'attr' => ['rows' => 6, 'placeholder' => 'Describe the mission, the tasks and what the student will learn.'],
            ])
            ->add('catalogFile', FileType::class, [
                'label' => 'PDF catalog',
                'mapped' => false,
                'required' => false,
                'help' => 'Optional. PDF only, up to 10 MB. Uploading a new file replaces the current one.',
                'constraints' => [
                    new File(
                        maxSize: '10M',
                        mimeTypes: ['application/pdf'],
                        mimeTypesMessage: 'Please upload a PDF file.',
                    ),
                ],
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(['data_class' => InternshipOffer::class]);
    }
}

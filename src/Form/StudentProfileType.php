<?php
namespace App\Form;
use App\Entity\StudentProfile;
use App\Validator\UploadConstraints;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\FileType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
class StudentProfileType extends AbstractType {
 public function buildForm(FormBuilderInterface $builder,array $options): void {
  $builder->add('studentNumber',TextType::class,['label'=>'Student number'])
   ->add('program',TextType::class,['label'=>'Program'])
   ->add('promotion',TextType::class,['label'=>'Promotion'])
   ->add('photoFile',FileType::class,['mapped'=>false,'required'=>false,'label'=>'Profile photo','constraints'=>[UploadConstraints::image()]])
   ->add('cvFile',FileType::class,['mapped'=>false,'required'=>false,'label'=>'CV (PDF)','constraints'=>[UploadConstraints::pdf()]]);
 }
 public function configureOptions(OptionsResolver $resolver): void {$resolver->setDefaults(['data_class'=>StudentProfile::class]);}
}

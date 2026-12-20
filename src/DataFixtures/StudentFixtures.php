<?php
namespace App\DataFixtures;
use App\Entity\Application;
use App\Entity\InternshipOffer;
use App\Entity\Notification;
use App\Entity\StudentProfile;
use App\Entity\User;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Common\DataFixtures\DependentFixtureInterface;
use Doctrine\Persistence\ObjectManager;
class StudentFixtures extends Fixture implements DependentFixtureInterface {
 public function getDependencies(): array {return [CatalogFixtures::class];}
 public function load(ObjectManager $manager): void {
  $studentData=[['Amine','Ben Salah','amine.bensalah@example.com','STU-2026-001'],['Sara','Trabelsi','sara.trabelsi@example.com','STU-2026-002'],['Youssef','Gharbi','youssef.gharbi@example.com','STU-2026-003']];
  $students=[];
  foreach($studentData as $i=>[$first,$last,$email,$number]){
   $user=(new User())->setEmail($email)->setFirstName($first)->setLastName($last)->setRoles([User::ROLE_STUDENT])->setPassword(password_hash('ChangeMe123!',PASSWORD_DEFAULT));
   $profile=(new StudentProfile())->setStudentNumber($number)->setProgram('Computer Science')->setPromotion('2026')->setUser($user);
   $manager->persist($user);$manager->persist($profile);$students[]=['user'=>$user,'profile'=>$profile];
  }
  $applications=[[0,0,Application::STATUS_SUBMITTED],[0,1,Application::STATUS_ACCEPTED],[0,2,Application::STATUS_REJECTED],[1,0,Application::STATUS_SUBMITTED],[1,3,Application::STATUS_WITHDRAWN],[2,1,Application::STATUS_SUBMITTED]];
  foreach($applications as $i=>[$studentIndex,$offerIndex,$status]){
   $offer=$this->getReference('offer_'.$offerIndex,InternshipOffer::class);
   $student=$students[$studentIndex];
   $application=(new Application())->setStudentProfile($student['profile'])->setInternshipOffer($offer)->setStatus($status)->setMessage('I am very interested in this internship.')->setCvPath('demo/cv.pdf')->setLetterPath('demo/cover-letter.pdf');
   $manager->persist($application);
   $notification=(new Notification())->setRecipient($student['user'])->setMessage(sprintf('Your application to "%s" is now %s.',$offer->getTitle(),$status))->setIsRead($status===Application::STATUS_SUBMITTED);
   $manager->persist($notification);
  }
  $manager->flush();
 }
}

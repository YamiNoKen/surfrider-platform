<?php
namespace App\Controller;
use App\Entity\StudentProfile;
use App\Entity\User;
use App\Form\StudentProfileType;
use App\Service\FileStorage;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\ResponseHeaderBag;
use Symfony\Component\Routing\Attribute\Route;
class StudentProfileController extends AbstractController {
 #[Route('/student/profile',name:'student_profile',methods:['GET','POST'])]
 public function profile(Request $request,Security $security,EntityManagerInterface $em,FileStorage $storage): Response {
  $user=$security->getUser();
  if(!$user instanceof User || !$user->hasRole(User::ROLE_STUDENT)) throw $this->createAccessDeniedException();
  $profile=$user->getStudentProfile() ?? new StudentProfile(); $isNew=$profile->getId()===null;
  $form=$this->createForm(StudentProfileType::class,$profile); $form->handleRequest($request);
  if($form->isSubmitted() && $form->isValid()) {
   $photo=$form->get('photoFile')->getData();
   if($photo!==null){$storage->remove($profile->getPhotoPath(),true);$profile->setPhotoPath($storage->storePhoto($photo));}
   $cv=$form->get('cvFile')->getData();
   if($cv!==null){$storage->remove($profile->getCvPath());$profile->setCvPath($storage->storePdf($cv,'students/cv'));}
   $profile->setUser($user);$em->persist($profile);$em->flush();
   $this->addFlash('success',$isNew?'Student profile created.':'Student profile updated.');
   return $this->redirectToRoute('student_profile');
  }
  return $this->render('student/profile.html.twig',['form'=>$form,'profile'=>$profile,'editing'=>$isNew||$request->isMethod('POST')||$request->query->getBoolean('edit'),'user'=>$user]);
 }
 #[Route('/student/cv',name:'student_cv',methods:['GET'])]
 public function cv(Security $security,FileStorage $storage): Response {
  $user=$security->getUser();$profile=$user instanceof User?$user->getStudentProfile():null;
  if($profile===null||$profile->getCvPath()===null)throw $this->createNotFoundException();
  $response=new BinaryFileResponse($storage->privatePath($profile->getCvPath()));
  $response->headers->set('Content-Type','application/pdf');$response->setContentDisposition(ResponseHeaderBag::DISPOSITION_INLINE,'cv.pdf');return $response;
 }
}

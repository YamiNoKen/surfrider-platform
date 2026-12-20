<?php
namespace App\Controller;
use App\Entity\User;
use App\Repository\NotificationRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
class NotificationController extends AbstractController {
 #[Route('/notifications',name:'notification_index',methods:['GET'])]
 public function index(Security $security,NotificationRepository $notifications): Response {
  $user=$security->getUser();if(!$user instanceof User)throw $this->createAccessDeniedException();
  return $this->render('notification/index.html.twig',['notifications'=>$notifications->findLatestForUser($user),'unread'=>$notifications->countUnread($user)]);
 }
 #[Route('/notifications/read-all',name:'notification_read_all',methods:['POST'])]
 public function readAll(Request $request,Security $security,NotificationRepository $notifications): Response {
  $user=$security->getUser();
  if($user instanceof User && $this->isCsrfTokenValid('notifications_read',(string)$request->request->get('_token'))){$notifications->markAllRead($user);$this->addFlash('success','All notifications marked as read.');}
  return $this->redirectToRoute('notification_index');
 }
}

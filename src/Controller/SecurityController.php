<?php

namespace App\Controller;

use App\Service\UserRegistrationService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Csrf\CsrfToken;
use Symfony\Component\Security\Csrf\CsrfTokenManagerInterface;
use Symfony\Component\Security\Http\Authentication\AuthenticationUtils;

class SecurityController extends AbstractController
{
    #[Route('/login', name: 'app_login', methods: ['GET', 'POST'])]
    public function login(AuthenticationUtils $authenticationUtils): Response
    {
        if ($this->getUser() !== null) {
            return $this->redirectToRoute('app_home');
        }

        return $this->render('security/login.html.twig', [
            'last_username' => $authenticationUtils->getLastUsername(),
            'error' => $authenticationUtils->getLastAuthenticationError(),
        ]);
    }

    #[Route('/logout', name: 'app_logout', methods: ['GET'])]
    public function logout(): never
    {
        throw new \LogicException('The logout route is intercepted by the security firewall.');
    }

    #[Route('/register', name: 'app_register', methods: ['GET', 'POST'])]
    public function register(
        Request $request,
        CsrfTokenManagerInterface $csrfTokenManager,
        UserRegistrationService $registration,
        EntityManagerInterface $entityManager
    ): Response {
        if ($request->isMethod('POST')) {
            $csrfToken = new CsrfToken('register', (string) $request->request->get('_token'));
            if (!$csrfTokenManager->isTokenValid($csrfToken)) {
                $this->addFlash('error', 'The registration form expired. Please try again.');
            } elseif ($request->request->get('password') !== $request->request->get('password_confirmation')) {
                $this->addFlash('error', 'The password confirmation does not match.');
            } else {
                try {
                    $registration->registerStudent(
                        (string) $request->request->get('email'),
                        (string) $request->request->get('firstName'),
                        (string) $request->request->get('lastName'),
                        (string) $request->request->get('password')
                    );
                    $entityManager->flush();
                    $this->addFlash('success', 'Your student account has been created. You can now sign in.');
                    return $this->redirectToRoute('app_login');
                } catch (\DomainException | \InvalidArgumentException $exception) {
                    $this->addFlash('error', $exception->getMessage());
                }
            }
        }

        return $this->render('security/register.html.twig');
    }
}

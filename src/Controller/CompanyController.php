<?php

namespace App\Controller;

use App\Entity\Company;
use App\Entity\CompanyRepresentative;
use App\Entity\User;
use App\Form\CompanyType;
use App\Service\ActivityLogService;
use App\Service\CurrentCompany;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * A company representative manages only their own company.
 */
#[Route('/companies')]
class CompanyController extends AbstractController
{
    #[IsGranted('ROLE_COMPANY')]
    #[Route('', name: 'company_index', methods: ['GET'])]
    public function index(): Response
    {
        return $this->redirectToRoute('company_mine');
    }

    #[IsGranted('ROLE_COMPANY')]
    #[Route('/mine', name: 'company_mine', methods: ['GET'])]
    public function mine(CurrentCompany $current): Response
    {
        $company = $current->get();
        if ($company === null) {
            $this->addFlash('info', 'Create your company first. You can publish offers once it is verified.');
            return $this->redirectToRoute('company_new');
        }

        return $this->render('company/show.html.twig', [
            'company' => $company,
            'canManage' => true,
        ]);
    }

    #[IsGranted('ROLE_COMPANY')]
    #[Route('/new', name: 'company_new', methods: ['GET', 'POST'])]
    public function new(
        Request $request,
        EntityManagerInterface $em,
        CurrentCompany $current,
        ActivityLogService $activityLog
    ): Response {
        $representative = $this->getUser();
        if (!$representative instanceof CompanyRepresentative) {
            throw $this->createAccessDeniedException();
        }

        if ($current->get() !== null) {
            $this->addFlash('info', 'You already have a company. You can edit its details here.');
            return $this->redirectToRoute('company_mine');
        }

        $company = new Company();
        $form = $this->createForm(CompanyType::class, $company);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $this->storeLogo($form->get('logoFile')->getData(), $company);
            $representative->setCompany($company);
            $em->persist($company);
            $em->flush();

            $activityLog->record($representative, 'company.created', 'Company', $company->getId());
            $em->flush();

            $this->addFlash('success', 'Company created. An administrator must verify it before offers can be published.');
            return $this->redirectToRoute('company_mine');
        }

        return $this->render('company/form.html.twig', [
            'form' => $form,
            'title' => 'Create your company',
        ]);
    }

    #[Route('/{id<\d+>}', name: 'company_show', methods: ['GET'])]
    public function show(Company $company, CurrentCompany $current): Response
    {
        return $this->render('company/show.html.twig', [
            'company' => $company,
            'canManage' => $this->isOwner($company, $current),
        ]);
    }

    #[IsGranted('ROLE_COMPANY')]
    #[Route('/{id<\d+>}/edit', name: 'company_edit', methods: ['GET', 'POST'])]
    public function edit(
        Company $company,
        Request $request,
        EntityManagerInterface $em,
        CurrentCompany $current,
        ActivityLogService $activityLog
    ): Response {
        $this->assertOwner($company, $current);

        $form = $this->createForm(CompanyType::class, $company);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $this->storeLogo($form->get('logoFile')->getData(), $company);
            $em->flush();

            $actor = $this->getUser();
            if ($actor instanceof User) {
                $activityLog->record($actor, 'company.updated', 'Company', $company->getId());
                $em->flush();
            }

            $this->addFlash('success', 'Company details updated.');
            return $this->redirectToRoute('company_mine');
        }

        return $this->render('company/form.html.twig', [
            'form' => $form,
            'title' => 'Edit your company',
            'company' => $company,
        ]);
    }

    #[IsGranted('ROLE_COMPANY')]
    #[Route('/{id<\d+>}/delete', name: 'company_delete', methods: ['POST'])]
    public function delete(
        Company $company,
        Request $request,
        EntityManagerInterface $em,
        CurrentCompany $current,
        ActivityLogService $activityLog
    ): Response {
        $this->assertOwner($company, $current);

        if (!$this->isCsrfTokenValid('delete'.$company->getId(), $request->getPayload()->getString('_token'))) {
            throw $this->createAccessDeniedException('Invalid CSRF token.');
        }

        if ($company->getOffers()->count() > 0) {
            $this->addFlash('error', 'This company has internship offers and cannot be deleted. Keeping it preserves application and agreement history.');
            return $this->redirectToRoute('company_mine');
        }

        $actor = $this->getUser();
        if ($actor instanceof User) {
            $activityLog->record($actor, 'company.deleted', 'Company', $company->getId(), [
                'company_name' => $company->getName(),
            ]);
        }

        $this->deleteLogoFile($company);
        $em->remove($company);
        $em->flush();

        $this->addFlash('success', 'Company and its offers were deleted.');
        return $this->redirectToRoute('company_index');
    }

    private function isOwner(Company $company, CurrentCompany $current): bool
    {
        $mine = $current->get();
        return $mine !== null && $mine->getId() === $company->getId();
    }

    private function assertOwner(Company $company, CurrentCompany $current): void
    {
        if (!$this->isOwner($company, $current)) {
            throw $this->createNotFoundException('This company is not available.');
        }
    }

    private function storeLogo(?UploadedFile $file, Company $company): void
    {
        if ($file === null) {
            return;
        }

        $this->deleteLogoFile($company);

        $dir = $this->getParameter('upload_dir').'/companies/logos';
        if (!is_dir($dir)) {
            mkdir($dir, 0775, true);
        }

        $name = bin2hex(random_bytes(8)).'.'.$file->guessExtension();
        $file->move($dir, $name);
        $company->setLogoPath('uploads/companies/logos/'.$name);
    }

    private function deleteLogoFile(Company $company): void
    {
        if ($company->getLogoPath() === null) {
            return;
        }

        $path = $this->getParameter('kernel.project_dir').'/public/'.$company->getLogoPath();
        if (is_file($path)) {
            unlink($path);
        }
    }
}

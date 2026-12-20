<?php

namespace App\Controller;

use App\Entity\Company;
use App\Entity\CompanyRepresentative;
use App\Form\CompanyType;
use App\Service\CurrentCompany;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * A company representative has exactly one company. They create it once, then edit it freely.
 */

#[Route('/companies')]
class CompanyController extends AbstractController
{
    /** There is no public company list for representatives, so this goes to their own company. */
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
            $this->addFlash('info', 'Create your company first. You can publish internship offers once it is set up.');

            return $this->redirectToRoute('company_new');
        }

        return $this->render('company/show.html.twig', [
            'company' => $company,
            'canManage' => true,
        ]);
    }

    #[IsGranted('ROLE_COMPANY')]
    #[Route('/new', name: 'company_new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $em, CurrentCompany $current): Response
    {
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

            $this->addFlash('success', 'Company created. Your offers will be published under this company once an administrator verifies it.');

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
    public function edit(Company $company, Request $request, EntityManagerInterface $em, CurrentCompany $current): Response
    {
        $this->assertOwner($company, $current);

        $form = $this->createForm(CompanyType::class, $company);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $this->storeLogo($form->get('logoFile')->getData(), $company);
            $em->flush();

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
    public function delete(Company $company, Request $request, EntityManagerInterface $em, CurrentCompany $current): Response
    {
        $this->assertOwner($company, $current);

        if (!$this->isCsrfTokenValid('delete'.$company->getId(), $request->getPayload()->getString('_token'))) {
            throw $this->createAccessDeniedException('Invalid CSRF token.');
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

    /** Only the representative's own company can be edited or deleted. */
    private function assertOwner(Company $company, CurrentCompany $current): void
    {
        if (!$this->isOwner($company, $current)) {
            throw $this->createNotFoundException('This company is not available.');
        }
    }

    /**
     * Saves an uploaded logo under public/uploads/companies/logos and records its path.
     * The previous logo file is removed when a new one replaces it.
     */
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

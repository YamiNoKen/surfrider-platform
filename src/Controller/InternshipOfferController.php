<?php

namespace App\Controller;

use App\Entity\InternshipOffer;
use App\Entity\Skill;
use App\Entity\User;
use App\Form\InternshipOfferType;
use App\Repository\ApplicationRepository;
use App\Repository\CompanyRepository;
use App\Repository\InternshipOfferRepository;
use App\Repository\SkillRepository;
use App\Service\ActivityLogService;
use App\Service\CurrentCompany;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\FormError;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/offers')]
class InternshipOfferController extends AbstractController
{
    private const PER_PAGE = 10;

    /** Public catalog: published offers from every company, with search, filters and pagination. */
    #[Route('', name: 'offer_index', methods: ['GET'])]
    public function index(Request $request, InternshipOfferRepository $offers, SkillRepository $skills, CompanyRepository $companies): Response
    {
        $errors = [];

        $criteria = [
            'q' => trim((string) $request->query->get('q', '')),
            'skill' => $this->optionalPositiveInt($request, 'skill', 'Skill', $errors),
            'city' => trim((string) $request->query->get('city', '')),
            'minWeeks' => $this->optionalPositiveInt($request, 'minWeeks', 'Minimum weeks', $errors),
            'maxWeeks' => $this->optionalPositiveInt($request, 'maxWeeks', 'Maximum weeks', $errors),
        ];

        if ($criteria['minWeeks'] !== null && $criteria['maxWeeks'] !== null && $criteria['minWeeks'] > $criteria['maxWeeks']) {
            $errors[] = 'Minimum weeks cannot be greater than maximum weeks. Both duration filters were ignored.';
            $criteria['minWeeks'] = null;
            $criteria['maxWeeks'] = null;
        }

        $page = $this->optionalPositiveInt($request, 'page', 'Page', $errors) ?? 1;
        $paginator = $offers->findPublishedByFilters($criteria, $page, self::PER_PAGE);
        $pages = max(1, (int) ceil(count($paginator) / self::PER_PAGE));

        $companyNames = array_map(
            static fn ($company) => $company->getName(),
            $companies->findBy([], ['name' => 'ASC']),
        );

        return $this->render('offer/index.html.twig', [
            'offers' => $paginator,
            'skills' => $skills->findAllOrderedByName(),
            'companyNames' => $companyNames,
            'criteria' => $criteria,
            'page' => $page,
            'pages' => $pages,
            'errors' => $errors,
        ]);
    }

    /** The representative's own offers, in every status. */
    #[Route('/manage', name: 'offer_manage', methods: ['GET'])]
    public function manage(InternshipOfferRepository $offers, CurrentCompany $current): Response
    {
        $company = $current->get();

        if ($company === null) {
            $this->addFlash('info', 'Create your company first. Offers are published under it.');

            return $this->redirectToRoute('company_new');
        }

        return $this->render('offer/manage.html.twig', [
            'offers' => $offers->findBy(['company' => $company], ['createdAt' => 'DESC']),
        ]);
    }

    #[Route('/new', name: 'offer_new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $em, SkillRepository $skills, CurrentCompany $current, ActivityLogService $activityLog): Response
    {
        $company = $current->get();

        if ($company === null) {
            $this->addFlash('info', 'Create your company before adding internship offers.');

            return $this->redirectToRoute('company_new');
        }

        $offer = new InternshipOffer();
        $offer->setCompany($company);

        $form = $this->createForm(InternshipOfferType::class, $offer);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid() && $this->checkContent($form, $offer)) {
            $this->applyCatalog($form, $offer);
            $this->syncSkills($offer, (string) $form->get('skillsText')->getData(), $skills, $em);
            $em->persist($offer);
            $em->flush();

            $actor = $this->getUser();
            if ($actor instanceof User) {
                $activityLog->record($actor, 'offer.created', 'InternshipOffer', $offer->getId());
                $em->flush();
            }

            $this->addFlash('success', 'Offer saved as draft. Publish it when you are ready.');

            return $this->redirectToRoute('offer_manage');
        }

        return $this->render('offer/form.html.twig', [
            'form' => $form,
            'title' => 'New internship offer',
            'company' => $company,
            'skills' => $skills->findAllOrderedByName(),
        ]);
    }

    /** Public offer page, visible to everyone. */
    #[Route('/{id<\d+>}', name: 'offer_show', methods: ['GET'])]
    public function show(InternshipOffer $offer, CurrentCompany $current): Response
    {
        return $this->render('offer/show.html.twig', [
            'offer' => $offer,
            'canManage' => $this->isOwner($offer, $current),
        ]);
    }

    #[Route('/{id<\d+>}/edit', name: 'offer_edit', methods: ['GET', 'POST'])]
    public function edit(InternshipOffer $offer, Request $request, EntityManagerInterface $em, SkillRepository $skills, CurrentCompany $current, ActivityLogService $activityLog): Response
    {
        $this->assertOwner($offer, $current);

        $form = $this->createForm(InternshipOfferType::class, $offer);

        // Pre-fill the comma-separated field with the offer's current skills.
        if (!$form->isSubmitted()) {
            $names = array_map(static fn (Skill $s) => $s->getName(), $offer->getSkills()->toArray());
            $form->get('skillsText')->setData(implode(', ', $names));
        }

        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid() && $this->checkContent($form, $offer)) {
            $this->applyCatalog($form, $offer);
            $this->syncSkills($offer, (string) $form->get('skillsText')->getData(), $skills, $em);
            $em->flush();

            $actor = $this->getUser();
            if ($actor instanceof User) {
                $activityLog->record($actor, 'offer.updated', 'InternshipOffer', $offer->getId());
                $em->flush();
            }

            $this->addFlash('success', 'Offer updated.');

            return $this->redirectToRoute('offer_manage');
        }

        return $this->render('offer/form.html.twig', [
            'form' => $form,
            'title' => 'Edit internship offer',
            'offer' => $offer,
            'company' => $offer->getCompany(),
            'skills' => $skills->findAllOrderedByName(),
        ]);
    }

    /** Publishing is refused unless the offer's company is verified. */
    #[Route('/{id<\d+>}/publish', name: 'offer_publish', methods: ['POST'])]
    public function publish(InternshipOffer $offer, Request $request, EntityManagerInterface $em, CurrentCompany $current, ActivityLogService $activityLog): Response
    {
        $this->assertOwner($offer, $current);
        $this->checkCsrf($offer, 'publish', $request);

        try {
            $offer->publish();
            $em->flush();
            $actor = $this->getUser();
            if ($actor instanceof User) {
                $activityLog->record($actor, 'offer.published', 'InternshipOffer', $offer->getId());
                $em->flush();
            }
            $this->addFlash('success', 'Offer published.');
        } catch (\LogicException $e) {
            $this->addFlash('error', $e->getMessage());
        }

        return $this->redirectToRoute('offer_manage');
    }

    #[Route('/{id<\d+>}/close', name: 'offer_close', methods: ['POST'])]
    public function close(InternshipOffer $offer, Request $request, EntityManagerInterface $em, CurrentCompany $current, ActivityLogService $activityLog): Response
    {
        $this->assertOwner($offer, $current);
        $this->checkCsrf($offer, 'close', $request);

        $offer->close();
        $em->flush();
        $actor = $this->getUser();
        if ($actor instanceof User) {
            $activityLog->record($actor, 'offer.closed', 'InternshipOffer', $offer->getId());
            $em->flush();
        }
        $this->addFlash('success', 'Offer closed.');

        return $this->redirectToRoute('offer_manage');
    }

    /**
     * Deletes the PDF catalog only. The offer must keep a written description,
     * because an offer needs at least one of the two.
     */
    #[Route('/{id<\d+>}/catalog/delete', name: 'offer_pdf_delete', methods: ['POST'])]
    public function deletePdf(InternshipOffer $offer, Request $request, EntityManagerInterface $em, CurrentCompany $current, ActivityLogService $activityLog): Response
    {
        $this->assertOwner($offer, $current);
        $this->checkCsrf($offer, 'pdf', $request);

        if ($offer->getCatalogPath() === null) {
            $this->addFlash('info', 'This offer has no PDF catalog.');
        } elseif (trim((string) $offer->getDescription()) === '') {
            $this->addFlash('error', 'Add a written description before removing the PDF catalog. An offer needs at least one of them.');
        } else {
            $this->deleteCatalogFile($offer);
            $offer->setCatalogPath(null);
            $em->flush();
            $actor = $this->getUser();
            if ($actor instanceof User) {
                $activityLog->record($actor, 'offer.catalog_deleted', 'InternshipOffer', $offer->getId());
                $em->flush();
            }
            $this->addFlash('success', 'PDF catalog deleted.');
        }

        return $this->redirectToRoute('offer_edit', ['id' => $offer->getId()]);
    }

    #[Route('/{id<\d+>}/delete', name: 'offer_delete', methods: ['POST'])]
    public function delete(InternshipOffer $offer, Request $request, EntityManagerInterface $em, CurrentCompany $current, ApplicationRepository $applications, ActivityLogService $activityLog): Response
    {
        $this->assertOwner($offer, $current);
        $this->checkCsrf($offer, 'delete', $request);

        if ($applications->count(['internshipOffer' => $offer]) > 0) {
            $this->addFlash('error', 'This offer already has applications and cannot be deleted. Close it instead to preserve the internship history.');
            return $this->redirectToRoute('offer_manage');
        }

        $this->deleteCatalogFile($offer);
        $actor = $this->getUser();
        if ($actor instanceof User) {
            $activityLog->record($actor, 'offer.deleted', 'InternshipOffer', $offer->getId());
        }
        $em->remove($offer);
        $em->flush();
        $this->addFlash('success', 'Offer deleted.');

        return $this->redirectToRoute('offer_manage');
    }

    private function isOwner(InternshipOffer $offer, CurrentCompany $current): bool
    {
        $mine = $current->get();

        return $mine !== null && $offer->getCompany()?->getId() === $mine->getId();
    }

    /** Only offers from the representative's own company can be changed. */
    private function assertOwner(InternshipOffer $offer, CurrentCompany $current): void
    {
        if (!$this->isOwner($offer, $current)) {
            throw $this->createNotFoundException('This offer is not available.');
        }
    }

    /**
     * Reads an optional whole number from the query string.
     * Empty values are ignored. Invalid values add a readable message to $errors and return null.
     */
    private function optionalPositiveInt(Request $request, string $key, string $label, array &$errors): ?int
    {
        $raw = trim((string) $request->query->get($key, ''));

        if ($raw === '') {
            return null;
        }

        if (!ctype_digit($raw) || (int) $raw < 1) {
            $errors[] = sprintf('%s must be a whole number greater than 0. This filter was ignored.', $label);

            return null;
        }

        return (int) $raw;
    }

    /**
     * An offer needs a written description, a PDF catalog, or both.
     * Returns false and shows an error on the description field when neither is present.
     */
    private function checkContent(FormInterface $form, InternshipOffer $offer): bool
    {
        $description = trim((string) $offer->getDescription());
        $offer->setDescription($description === '' ? null : $description);

        $uploadsNewPdf = $form->get('catalogFile')->getData() !== null;
        $hasExistingPdf = $offer->getCatalogPath() !== null;

        if ($offer->getDescription() === null && !$uploadsNewPdf && !$hasExistingPdf) {
            $form->get('description')->addError(new FormError('Write a description or upload a PDF catalog.'));

            return false;
        }

        return true;
    }

    /** Uploads a new PDF when one is chosen. Existing PDFs are kept until deleted with their own button. */
    private function applyCatalog(FormInterface $form, InternshipOffer $offer): void
    {
        $file = $form->get('catalogFile')->getData();

        if ($file !== null) {
            $this->storeCatalog($file, $offer);
        }
    }

    /** Saves an uploaded PDF under public/uploads/offers/catalogs and records its path. */
    private function storeCatalog(UploadedFile $file, InternshipOffer $offer): void
    {
        $this->deleteCatalogFile($offer);

        $dir = $this->getParameter('upload_dir').'/offers/catalogs';
        if (!is_dir($dir)) {
            mkdir($dir, 0775, true);
        }

        $name = bin2hex(random_bytes(8)).'.pdf';
        $file->move($dir, $name);

        $offer->setCatalogPath('uploads/offers/catalogs/'.$name);
    }

    private function deleteCatalogFile(InternshipOffer $offer): void
    {
        if ($offer->getCatalogPath() === null) {
            return;
        }

        $path = $this->getParameter('kernel.project_dir').'/public/'.$offer->getCatalogPath();
        if (is_file($path)) {
            unlink($path);
        }
    }

    /**
     * Turns "php, Symfony, DOCKER" into skill links for the offer.
     * Names are saved in uppercase. Existing skills are reused (case-insensitive);
     * unknown names become new skills.
     */
    private function syncSkills(InternshipOffer $offer, string $text, SkillRepository $skills, EntityManagerInterface $em): void
    {
        $wanted = [];
        foreach (explode(',', $text) as $raw) {
            $name = mb_strtoupper(trim($raw));
            if ($name !== '') {
                $wanted[mb_strtolower($name)] = mb_substr($name, 0, 80);
            }
        }

        // Unlink skills the company removed from the list.
        foreach ($offer->getSkills()->toArray() as $skill) {
            if (!isset($wanted[mb_strtolower($skill->getName())])) {
                $offer->removeSkill($skill);
            }
        }

        // Link existing skills, or create the ones that don't exist yet.
        foreach ($wanted as $name) {
            $skill = $skills->findOneByNameInsensitive($name);

            if ($skill === null) {
                $skill = (new Skill())->setName($name);
                $em->persist($skill);
            }

            $offer->addSkill($skill);
        }
    }

    private function checkCsrf(InternshipOffer $offer, string $action, Request $request): void
    {
        if (!$this->isCsrfTokenValid($action.$offer->getId(), $request->getPayload()->getString('_token'))) {
            throw $this->createAccessDeniedException('Invalid CSRF token.');
        }
    }
}

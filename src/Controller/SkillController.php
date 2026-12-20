<?php

namespace App\Controller;

use App\Entity\Skill;
use App\Entity\User;
use App\Repository\SkillRepository;
use App\Service\ActivityLogService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_ADMIN')]
#[Route('/skills')]
class SkillController extends AbstractController
{
    #[Route('', name: 'skill_index', methods: ['GET', 'POST'])]
    public function index(
        Request $request,
        SkillRepository $skills,
        EntityManagerInterface $em,
        ActivityLogService $activityLog
    ): Response {
        if ($request->isMethod('POST')) {
            if (!$this->isCsrfTokenValid('skill_create', (string) $request->request->get('_token'))) {
                throw $this->createAccessDeniedException('Invalid security token.');
            }

            try {
                $name = mb_strtoupper(trim($request->request->getString('name')));
                if ($name === '' || mb_strlen($name) > 80) {
                    throw new \InvalidArgumentException('Enter a skill name of 1 to 80 characters.');
                }
                if ($skills->findOneByNameInsensitive($name) !== null) {
                    throw new \InvalidArgumentException('This skill already exists.');
                }

                $skill = (new Skill())->setName($name);
                $em->persist($skill);
                $em->flush();

                $actor = $this->getUser();
                if ($actor instanceof User) {
                    $activityLog->record($actor, 'skill.created', 'Skill', $skill->getId());
                    $em->flush();
                }

                $this->addFlash('success', 'Skill created.');
                return $this->redirectToRoute('skill_index');
            } catch (\InvalidArgumentException $exception) {
                $this->addFlash('error', $exception->getMessage());
            }
        }

        return $this->render('admin/skills.html.twig', [
            'skills' => $skills->findAllOrderedByName(),
        ]);
    }

    #[Route('/{id<\d+>}/rename', name: 'skill_rename', methods: ['POST'])]
    public function rename(
        Skill $skill,
        Request $request,
        SkillRepository $skills,
        EntityManagerInterface $em,
        ActivityLogService $activityLog
    ): Response {
        if (!$this->isCsrfTokenValid('skill_rename_'.$skill->getId(), (string) $request->request->get('_token'))) {
            throw $this->createAccessDeniedException('Invalid security token.');
        }

        try {
            $name = mb_strtoupper(trim($request->request->getString('name')));
            if ($name === '' || mb_strlen($name) > 80) {
                throw new \InvalidArgumentException('Enter a skill name of 1 to 80 characters.');
            }

            $existing = $skills->findOneByNameInsensitive($name);
            if ($existing !== null && $existing->getId() !== $skill->getId()) {
                throw new \InvalidArgumentException('This skill already exists.');
            }

            $skill->setName($name);
            $em->flush();

            $actor = $this->getUser();
            if ($actor instanceof User) {
                $activityLog->record($actor, 'skill.renamed', 'Skill', $skill->getId());
                $em->flush();
            }

            $this->addFlash('success', 'Skill updated.');
        } catch (\InvalidArgumentException $exception) {
            $this->addFlash('error', $exception->getMessage());
        }

        return $this->redirectToRoute('skill_index');
    }

    #[Route('/{id<\d+>}/delete', name: 'skill_delete', methods: ['POST'])]
    public function delete(
        Skill $skill,
        Request $request,
        EntityManagerInterface $em,
        ActivityLogService $activityLog
    ): Response {
        if (!$this->isCsrfTokenValid('skill'.$skill->getId(), (string) $request->request->get('_token'))) {
            throw $this->createAccessDeniedException('Invalid security token.');
        }

        $name = $skill->getName();
        foreach ($skill->getOffers()->toArray() as $offer) {
            $offer->removeSkill($skill);
        }
        foreach ($skill->getStudentProfiles()->toArray() as $profile) {
            $profile->removeSkill($skill);
        }

        $actor = $this->getUser();
        if ($actor instanceof User) {
            $activityLog->record($actor, 'skill.deleted', 'Skill', $skill->getId(), ['name' => $name]);
        }

        $em->remove($skill);
        $em->flush();

        $this->addFlash('success', sprintf('Skill "%s" deleted from the catalog.', $name));
        return $this->redirectToRoute('skill_index');
    }
}

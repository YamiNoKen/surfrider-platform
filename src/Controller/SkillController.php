<?php

namespace App\Controller;

use App\Entity\Skill;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/skills')]
class SkillController extends AbstractController
{
    /**
     * Deletes a skill from the database. It is also removed from every offer that uses it,
     * so no offer is left pointing at a skill that no longer exists.
     */
    #[Route('/{id<\d+>}/delete', name: 'skill_delete', methods: ['POST'])]
    public function delete(Skill $skill, Request $request, EntityManagerInterface $em): Response
    {
        if (!$this->isCsrfTokenValid('skill'.$skill->getId(), $request->getPayload()->getString('_token'))) {
            throw $this->createAccessDeniedException('Invalid CSRF token.');
        }

        $offerCount = count($skill->getOffers());
        $name = $skill->getName();

        foreach ($skill->getOffers()->toArray() as $offer) {
            $offer->removeSkill($skill);
        }

        $em->remove($skill);
        $em->flush();

        $message = sprintf('Skill "%s" deleted.', $name);
        if ($offerCount > 0) {
            $message = sprintf('Skill "%s" deleted and removed from %d offer%s.', $name, $offerCount, $offerCount > 1 ? 's' : '');
        }
        $this->addFlash('success', $message);

        // Return to the page the user came from. Only local paths are accepted.
        $back = (string) $request->request->get('back', '');
        $target = (str_starts_with($back, '/') && !str_starts_with($back, '//'))
            ? $back
            : $this->generateUrl('offer_manage');

        return $this->redirect($target);
    }
}

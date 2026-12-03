<?php

namespace App\Controller;

use App\Entity\Comment;
use App\Entity\Deliverable;
use App\Entity\PfeSubject;
use App\Entity\User;
use App\Form\CommentType;
use App\Security\DeliverableVoter;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class CommentController extends AbstractController
{
    #[Route('/pfe/{id}/comments', name: 'app_pfe_comment', methods: ['GET', 'POST'], requirements: ['id' => '\d+'])]
    public function pfe(PfeSubject $pfeSubject, Request $request, EntityManagerInterface $em): Response
    {
        $user = $this->currentUser();
        $allowed = in_array('ROLE_ADMIN', $user->getRoles(), true)
            || in_array('ROLE_ADMINISTRATION', $user->getRoles(), true)
            || ($user instanceof \App\Entity\Student && $pfeSubject->getStudent() === $user)
            || ($user instanceof \App\Entity\AcademicSupervisor && $pfeSubject->getAcademicSupervisor() === $user)
            || ($user instanceof \App\Entity\CompanySupervisor && $pfeSubject->getCompanySupervisor() === $user);
        if (!$allowed) {
            throw $this->createAccessDeniedException();
        }

        $comment = new Comment();
        $form = $this->createForm(CommentType::class, $comment);
        $form->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            $comment->setAuthor($user)->setPfeSubject($pfeSubject);
            $em->persist($comment);
            $em->flush();

            return $this->redirectToRoute('app_pfe_my_show', ['id' => $pfeSubject->getId()]);
        }

        return $this->render('comment/pfe.html.twig', [
            'form' => $form,
            'pfeSubject' => $pfeSubject,
        ], $form->isSubmitted() ? new Response(status: Response::HTTP_UNPROCESSABLE_ENTITY) : new Response());
    }

    #[Route('/deliverables/{id}/comments', name: 'app_deliverable_comment', methods: ['GET', 'POST'], requirements: ['id' => '\d+'])]
    public function deliverable(Deliverable $deliverable, Request $request, EntityManagerInterface $em): Response
    {
        $this->denyAccessUnlessGranted(DeliverableVoter::VIEW, $deliverable);
        $user = $this->currentUser();
        $comment = new Comment();
        $form = $this->createForm(CommentType::class, $comment);
        $form->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            $comment->setAuthor($user)->setDeliverable($deliverable);
            $em->persist($comment);
            $em->flush();

            return $this->redirectToRoute('app_milestone_show', ['id' => $deliverable->getMilestone()->getId()]);
        }

        return $this->render('comment/deliverable.html.twig', [
            'form' => $form,
            'deliverable' => $deliverable,
        ], $form->isSubmitted() ? new Response(status: Response::HTTP_UNPROCESSABLE_ENTITY) : new Response());
    }

    private function currentUser(): User
    {
        $user = $this->getUser();
        if (!$user instanceof User) {
            throw $this->createAccessDeniedException();
        }

        return $user;
    }
}

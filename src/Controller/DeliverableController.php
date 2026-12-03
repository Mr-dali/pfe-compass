<?php

namespace App\Controller;

use App\Entity\Deliverable;
use App\Entity\Milestone;
use App\Entity\User;
use App\Enum\DeliverableStatus;
use App\Form\DeliverableEvaluationType;
use App\Form\DeliverableType;
use App\Security\DeliverableVoter;
use App\Service\DeliverableStorage;
use App\Service\DeliverableWorkflow;
use App\Service\JournalService;
use Doctrine\ORM\EntityManagerInterface;
use RuntimeException;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\File\Exception\FileException;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\HttpFoundation\ResponseHeaderBag;

#[Route('/milestones')]
class DeliverableController extends AbstractController
{
    #[Route('/{id}/deliverables/new', name: 'app_deliverable_new', methods: ['GET', 'POST'], requirements: ['id' => '\d+'])]
    public function new(
        Milestone $milestone,
        Request $request,
        EntityManagerInterface $em,
        DeliverableStorage $storage,
        DeliverableWorkflow $workflow,
        JournalService $journal,
    ): Response {
        $deliverable = new Deliverable();
        $deliverable->setMilestone($milestone);
        $this->denyAccessUnlessGranted(DeliverableVoter::SUBMIT, $deliverable);
        $form = $this->createForm(DeliverableType::class, $deliverable);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $file = $form->get('file')->getData();
            if (!$file instanceof UploadedFile) {
                throw new RuntimeException('Le formulaire validé ne contient pas de fichier.');
            }

            try {
                $storedName = $storage->store($file);
            } catch (FileException $exception) {
                $this->addFlash('error', 'Le fichier n’a pas pu être enregistré.');

                return $this->render('deliverable/new.html.twig', [
                    'milestone' => $milestone,
                    'form' => $form,
                ]);
            }

            $deliverable
                ->setFilePath($storedName)
                ->setFileName(basename($file->getClientOriginalName()));

            try {
                $workflow->submit($milestone, $deliverable);
            } catch (\DomainException $exception) {
                $storage->remove($storedName);
                $this->addFlash('error', $exception->getMessage());

                return $this->redirectToRoute('app_milestone_show', ['id' => $milestone->getId()]);
            }

            $milestone->addDeliverable($deliverable);
            $em->persist($deliverable);
            $journal->record($milestone->getPfeSubject(), 'Livrable soumis', $this->currentUser(), $deliverable->getTitle());
            $em->flush();
            $this->addFlash('success', 'Livrable déposé.');

            return $this->redirectToRoute('app_milestone_show', ['id' => $milestone->getId()]);
        }

        return $this->render('deliverable/new.html.twig', [
            'milestone' => $milestone,
            'form' => $form,
        ]);
    }

    #[Route('/deliverables/{id}/evaluate', name: 'app_deliverable_evaluate', methods: ['GET', 'POST'], requirements: ['id' => '\d+'])]
    public function evaluate(
        Deliverable $deliverable,
        Request $request,
        DeliverableWorkflow $workflow,
        EntityManagerInterface $em,
        JournalService $journal,
    ): Response {
        $this->denyAccessUnlessGranted(DeliverableVoter::EVALUATE, $deliverable);
        $form = $this->createForm(DeliverableEvaluationType::class);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $decision = DeliverableStatus::from((string) $form->get('decision')->getData());
            $scoreData = $form->get('score')->getData();
            $score = $scoreData === null ? null : (float) $scoreData;

            try {
                $workflow->evaluate(
                    $deliverable,
                    $this->currentUser(),
                    $decision,
                    $score,
                    $form->get('comments')->getData(),
                );
            } catch (\DomainException $exception) {
                $this->addFlash('error', $exception->getMessage());

                return $this->render('deliverable/evaluate.html.twig', [
                    'deliverable' => $deliverable,
                    'form' => $form,
                ]);
            }

            $journal->record(
                $deliverable->getMilestone()->getPfeSubject(),
                $decision === DeliverableStatus::VALIDATED ? 'Livrable validé' : 'Correction demandée',
                $this->currentUser(),
                $deliverable->getTitle(),
            );
            $em->flush();
            $this->addFlash('success', $decision === DeliverableStatus::VALIDATED ? 'Livrable validé.' : 'Correction demandée.');

            return $this->redirectToRoute('app_milestone_show', ['id' => $deliverable->getMilestone()->getId()]);
        }

        return $this->render('deliverable/evaluate.html.twig', [
            'deliverable' => $deliverable,
            'form' => $form,
        ]);
    }

    #[Route('/deliverables/{id}/download', name: 'app_deliverable_download', methods: ['GET'], requirements: ['id' => '\d+'])]
    public function download(Deliverable $deliverable, DeliverableStorage $storage): Response
    {
        $this->denyAccessUnlessGranted(DeliverableVoter::VIEW, $deliverable);
        $storedName = $deliverable->getFilePath();
        if ($storedName === null) {
            throw $this->createNotFoundException('Fichier de livrable introuvable.');
        }

        $path = $storage->getPath($storedName);
        if (!is_file($path)) {
            throw $this->createNotFoundException('Fichier de livrable introuvable.');
        }

        return $this->file(
            $path,
            $deliverable->getFileName() ?? 'livrable',
            ResponseHeaderBag::DISPOSITION_ATTACHMENT,
        );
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

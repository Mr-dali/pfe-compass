<?php

namespace App\Controller;

use App\Entity\Company;
use App\Form\CompanyType;
use App\Repository\CompanyRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Csrf\CsrfTokenManager;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/admin/companies')]
#[IsGranted('ROLE_ADMIN')]
class CompanyController extends AbstractController
{
    #[Route('', name: 'app_company_index', methods: ['GET'])]
    public function index(CompanyRepository $companies): Response
    {
        return $this->render('company/index.html.twig', [
            'companies' => $companies->findBy([], ['id' => 'DESC']),
        ]);
    }

    #[Route('/{id}', name: 'app_company_show', methods: ['GET'], requirements: ['id' => '\d+'])]
    public function show(Company $company): Response
    {
        return $this->render('company/show.html.twig', [
            'company' => $company,
        ]);
    }

    #[Route('/new', name: 'app_company_new', methods: ['GET'])]
    public function new(): Response
    {
        $form = $this->createForm(CompanyType::class);

        return $this->render('company/new.html.twig', [
            'form' => $form,
        ]);
    }

    #[Route('/create', name: 'app_company_create', methods: ['POST'])]
    public function create(Request $request, EntityManagerInterface $em): Response
    {
        $company = new Company();
        $form = $this->createForm(CompanyType::class, $company);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $em->persist($company);
            $em->flush();

            $this->addFlash('success', 'Entreprise ajoutée avec succès.');
            return $this->redirectToRoute('app_company_index');
        }

        return $this->render('company/new.html.twig', [
            'form' => $form,
        ]);
    }

    #[Route('/{id}/edit', name: 'app_company_edit', methods: ['GET'], requirements: ['id' => '\d+'])]
    public function edit(Company $company): Response
    {
        $form = $this->createForm(CompanyType::class, $company);

        return $this->render('company/edit.html.twig', [
            'form' => $form,
            'company' => $company,
        ]);
    }

    #[Route('/{id}/update', name: 'app_company_update', methods: ['POST'], requirements: ['id' => '\d+'])]
    public function update(Request $request, Company $company, EntityManagerInterface $em): Response
    {
        $form = $this->createForm(CompanyType::class, $company);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $em->flush();

            $this->addFlash('success', 'Entreprise modifiée avec succès.');
            return $this->redirectToRoute('app_company_show', ['id' => $company->getId()]);
        }

        return $this->render('company/edit.html.twig', [
            'form' => $form,
            'company' => $company,
        ]);
    }

    #[Route('/{id}/delete', name: 'app_company_delete', methods: ['POST'], requirements: ['id' => '\d+'])]
    public function delete(Request $request, Company $company, EntityManagerInterface $em, CsrfTokenManager $csrfTokenManager): Response
    {
        $token = $request->request->get('token');
        if (!$csrfTokenManager->isTokenValid('delete', $token)) {
            $this->addFlash('error', 'Token CSRF invalide.');
            return $this->redirectToRoute('app_company_index');
        }

        $em->remove($company);
        $em->flush();

        $this->addFlash('success', 'Entreprise supprimée avec succès.');
        return $this->redirectToRoute('app_company_index');
    }
}

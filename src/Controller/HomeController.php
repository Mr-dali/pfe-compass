<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class HomeController extends AbstractController
{
    #[Route('/', name: 'app_home')]
    public function index(): Response
    {
        return new Response(sprintf(
            '<h1>Bienvenue %s</h1><p>Rôles : %s</p><p><a href="/logout">Se déconnecter</a></p>',
            htmlspecialchars($this->getUser()->getFullName()),
            htmlspecialchars(implode(', ', $this->getUser()->getRoles()))
        ));
    }
}
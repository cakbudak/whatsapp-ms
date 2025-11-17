<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

class LandingController extends AbstractController
{
    #[Route('/', name: 'landing')]
    public function index(): Response
    {
        return $this->render('landing/index.html.twig');
    }

    #[Route('/datenschutz', name: 'privacy')]
    public function privacy(): Response
    {
        return $this->render('landing/privacy.html.twig');
    }

    #[Route('/datenschutz/loeschung', name: 'data_deletion')]
    public function dataDeletion(): Response
    {
        return $this->render('landing/data_deletion.html.twig');
    }

    #[Route('/impressum', name: 'imprint')]
    public function imprint(): Response
    {
        return $this->render('landing/imprint.html.twig');
    }
}

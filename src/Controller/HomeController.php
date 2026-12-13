<?php

namespace App\Controller;

use App\Entity\Series;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

final class HomeController extends AbstractController
{
    #[Route('/', name: 'app_home', methods: ['GET'])]
    public function index(): Response
    {
        return $this->render('home/index.html.twig');
    }

    #[Route('/dashboard', name: 'app_dashboard', methods: ['GET'])]
    #[IsGranted('ROLE_USER')]
    public function dashboard(EntityManagerInterface $entityManager): Response
    {
        $recentSeries = $entityManager->getRepository(Series::class)->findBy([
            'user' => $this->getUser(),
        ], ['id' => 'DESC'], 5);

        return $this->render('home/dashboard.html.twig', [
            'recentSeries' => $recentSeries,
        ]);
    }
}

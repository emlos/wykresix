<?php

namespace App\Controller;

use App\Entity\Series;
use App\Form\SeriesType;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_USER')]
class SeriesController extends AbstractController
{
    #[Route('/series/new', name: 'app_series_new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $entityManager): Response
    {
        $series = new Series();
        $form = $this->createForm(SeriesType::class, $series);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $series->setUser($this->getUser());

            $entityManager->persist($series);
            $entityManager->flush();

            $this->addFlash('success', 'Nowa seria została utworzona!');

            return $this->redirectToRoute('app_series_new');
        }

        return $this->render('series/new.html.twig', [
            'form' => $form,
        ]);
    }
}

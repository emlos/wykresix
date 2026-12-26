<?php

namespace App\Controller;

use App\Entity\User;
use App\Security\GoogleOAuth;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Core\Exception\CustomUserMessageAuthenticationException;
use Symfony\Component\Security\Http\Attribute\IsGranted;

final class GoogleController extends AbstractController
{
    #[Route('/oauth/google', name: 'app_google_start', methods: ['GET'])]
    public function start(Request $request, GoogleOAuth $google): Response
    {
        if ($this->getUser()) {
            return $this->redirectToRoute('app_dashboard');
        }
        if (!$google->isConfigured() || !$google->matchesRedirect($request)) {
            $this->addFlash('google_error', 'Google nie jest skonfigurowane dla tego adresu.');

            return $this->redirectToRoute('app_login');
        }

        return $google->redirect($request);
    }

    #[Route('/profile/polacz-google', name: 'app_google_link', methods: ['POST'])]
    #[IsGranted('ROLE_USER')]
    public function link(Request $request, GoogleOAuth $google, UserPasswordHasherInterface $hasher): Response
    {
        if (!$this->isCsrfTokenValid('google_link', $request->request->getString('_csrf_token'))) {
            throw $this->createAccessDeniedException();
        }

        $user = $this->getUser();
        if (!$user instanceof User || $user->getGoogleId() !== null || !$google->isConfigured() || !$google->matchesRedirect($request)) {
            return $this->redirectToRoute('app_profile');
        }
        if (!$user->hasLocalPassword() || !$hasher->isPasswordValid($user, $request->request->getString('password'))) {
            $this->addFlash('google_error', 'Podaj poprawne hasło, aby połączyć konto Google.');

            return $this->redirectToRoute('app_profile');
        }

        return $google->redirect($request, $user->getId());
    }

    #[Route('/oauth/google/callback', name: 'app_google_callback', methods: ['GET'])]
    public function callback(Request $request, GoogleOAuth $google, EntityManagerInterface $entityManager): Response
    {
        $user = $this->getUser();
        if (!$user instanceof User || !$this->isGranted('ROLE_USER')) {
            return $this->redirectToRoute('app_login');
        }

        try {
            $profile = $google->finish($request, $user->getId());
            if ($user->getGoogleId() !== null || strtolower($profile->getEmail()) !== $user->getEmail()) {
                throw new CustomUserMessageAuthenticationException('Wybierz konto Google z tym samym adresem e-mail.');
            }

            $user->setGoogleId($profile->getId());
            $entityManager->flush();
            $this->addFlash('google_success', 'Konto Google zostało połączone.');
        } catch (CustomUserMessageAuthenticationException $error) {
            $this->addFlash('google_error', $error->getMessageKey());
        } catch (UniqueConstraintViolationException) {
            $this->addFlash('google_error', 'To konto Google jest już połączone.');
        }

        return $this->redirectToRoute('app_profile');
    }
}

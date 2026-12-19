<?php

namespace App\Controller;

use App\Service\DemoMailboxAccess;
use App\Security\GoogleOAuth;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Core\Exception\CustomUserMessageAccountStatusException;
use Symfony\Component\Security\Http\Authentication\AuthenticationUtils;

final class SecurityController extends AbstractController
{
    #[Route('/logowanie', name: 'app_login', methods: ['GET', 'POST'])]
    public function login(AuthenticationUtils $authentication, Request $request, DemoMailboxAccess $mailbox, GoogleOAuth $google): Response
    {
        if ($this->getUser()) {
            return $this->redirectToRoute('app_dashboard');
        }

        $error = $authentication->getLastAuthenticationError();

        return $this->render('security/login.html.twig', [
            'last_email' => $authentication->getLastUsername(),
            'error' => $error,
            'activation_required' => $error instanceof CustomUserMessageAccountStatusException,
            'password_reset_available' => $mailbox->available($request),
            'google_configured' => $google->isConfigured(),
            'google_available' => $google->isConfigured() && $google->matchesRedirect($request),
        ]);
    }
}

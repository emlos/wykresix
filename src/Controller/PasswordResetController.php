<?php

namespace App\Controller;

use App\Form\NewPasswordType;
use App\Service\DemoMailboxAccess;
use App\Service\DemoPasswordReset;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;

final class PasswordResetController extends AbstractController
{
    #[Route('/przypomnij-haslo', name: 'app_forgot_password', methods: ['GET', 'POST'])]
    public function forgot(Request $request, DemoPasswordReset $reset, DemoMailboxAccess $mailbox): Response
    {
        if (!$mailbox->available($request)) {
            throw $this->createNotFoundException();
        }

        if ($request->isMethod('POST')) {
            if (!$this->isCsrfTokenValid('forgot_password', $request->request->getString('_csrf_token'))) {
                throw $this->createAccessDeniedException();
            }

            $reset->send(trim($request->request->getString('email')));
            $this->addFlash('reset_requested', 'Jeśli konto jest aktywne i ma własne hasło, wiadomość czeka w skrzynce');

            return $this->redirectToRoute('app_forgot_password');
        }

        return $this->render('password_reset/forgot.html.twig');
    }

    #[Route('/reset-hasla/{id}/{token}', name: 'app_reset_password', requirements: ['id' => '\d+', 'token' => '[a-f0-9]{64}'], methods: ['GET', 'POST'])]
    public function reset(
        Request $request,
        int $id,
        string $token,
        DemoPasswordReset $reset,
        DemoMailboxAccess $mailbox,
        UserPasswordHasherInterface $hasher,
        EntityManagerInterface $entityManager,
    ): Response {
        if (!$mailbox->available($request)) {
            throw $this->createNotFoundException();
        }

        $response = new Response(headers: ['Cache-Control' => 'no-store', 'Referrer-Policy' => 'no-referrer']);
        $user = $reset->account($id, $token);
        if (!$user) {
            $response->setStatusCode(400);

            return $this->render('password_reset/reset.html.twig', ['form' => null], $response);
        }

        $form = $this->createFormBuilder()->add('plainPassword', NewPasswordType::class)->getForm();
        $form->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            $user->setPassword($hasher->hashPassword($user, $form->get('plainPassword')->getData()));
            $user->invalidateTrustedDevices();
            $entityManager->flush();
            $reset->remove($user);

            $this->addFlash('success', 'Hasło zostało zmienione. Zaloguj się nowym hasłem.');

            return $this->redirectToRoute('app_login');
        }

        return $this->render('password_reset/reset.html.twig', ['form' => $form], $response);
    }
}

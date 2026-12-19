<?php

namespace App\Controller;

use App\Entity\User;
use App\Form\RegistrationType;
use App\Repository\UserRepository;
use App\Security\DemoMailTwoFactor;
use App\Service\DemoMailboxAccess;
use App\Service\DemoPasswordReset;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\ServiceUnavailableHttpException;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;

final class RegistrationController extends AbstractController
{
    #[Route('/rejestracja', name: 'app_register', methods: ['GET', 'POST'])]
    public function register(
        Request $request,
        UserPasswordHasherInterface $passwordHasher,
        EntityManagerInterface $entityManager,
    ): Response {
        if ($this->getUser()) {
            return $this->redirectToRoute('app_dashboard');
        }

        if (!$this->hasDemoMail()) {
            throw new ServiceUnavailableHttpException(null, 'Rejestracja jest teraz niedostępna.');
        }

        $user = new User();
        $form = $this->createForm(RegistrationType::class, $user);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $password = $form->get('plainPassword')->getData();
            $user->setPassword($passwordHasher->hashPassword($user, $password));
            $user->setActive(false);

            $entityManager->persist($user);
            $entityManager->flush();

            $pending = $request->getSession()->get('pending_activations', []);
            $pending[$user->getEmail()] = [
                'id' => $user->getId(),
                'token' => bin2hex(random_bytes(32)),
                'expires' => time() + 86400,
            ];
            $request->getSession()->set('pending_activations', $pending);
            $this->addFlash('activation_pending', 'Konto zostało utworzone. Potwierdź adres e-mail w skrzynce');

            return $this->redirectToRoute('app_login');
        }

        return $this->render('registration/register.html.twig', ['form' => $form]);
    }

    #[Route('/poczta', name: 'app_demo_mail', methods: ['GET', 'POST'])]
    public function mail(Request $request, DemoPasswordReset $passwordReset, DemoMailTwoFactor $twoFactor, DemoMailboxAccess $mailbox): Response
    {
        if (!$this->hasDemoMail()) {
            throw $this->createNotFoundException();
        }

        $email = strtolower(trim($request->request->getString('email')));
        $pending = $request->getSession()->get('pending_activations', []);
        $message = $pending[$email] ?? null;
        $local = $email !== '' && $mailbox->available($request);
        $change = $request->getSession()->get('demo_two_factor_change');
        $showChange = $local && $change && $change['email'] === $email && $change['expires'] > time()
            && $this->isGranted('ROLE_USER') && $this->getUser()->getUserIdentifier() === $email;

        $response = $this->render('registration/mail.html.twig', [
            'email' => $email,
            'message' => $message && $message['expires'] >= time() ? $message : null,
            'reset' => $local ? $passwordReset->message($email) : null,
            'two_factor_change' => $showChange ? $change : null,
            'two_factor_code' => $local && $this->isGranted('IS_AUTHENTICATED_2FA_IN_PROGRESS')
                ? $twoFactor->mailboxCode($request, $email) : null,
            'searched' => $request->isMethod('POST'),
        ]);
        $response->headers->set('Cache-Control', 'no-store');

        return $response;
    }

    #[Route('/activation/{token}', name: 'app_activate', requirements: ['token' => '[a-f0-9]{64}'], methods: ['POST'])]
    public function activate(Request $request, string $token, UserRepository $users, EntityManagerInterface $entityManager): Response
    {
        if (!$this->hasDemoMail()) {
            throw $this->createNotFoundException();
        }

        $session = $request->getSession();
        $pending = $session->get('pending_activations', []);
        foreach ($pending as $email => $message) {
            if (!hash_equals($message['token'], $token) || $message['expires'] < time()) {
                continue;
            }

            if (!$this->isCsrfTokenValid('activate_'.$token, $request->request->getString('_csrf_token'))) {
                break;
            }

            $user = $users->find($message['id']);
            if (!$user || $user->isActive() || $user->getEmail() !== $email) {
                break;
            }

            $user->setActive(true);
            $entityManager->flush();
            unset($pending[$email]);
            $session->set('pending_activations', $pending);

            return $this->render('registration/activation.html.twig', ['activated' => true]);
        }

        return $this->render('registration/activation.html.twig', ['activated' => false], new Response(status: 400));
    }

    private function hasDemoMail(): bool
    {
        return in_array($this->getParameter('kernel.environment'), ['dev', 'test'], true);
    }
}

<?php

namespace App\Controller;

use App\Entity\User;
use App\Service\DemoMailboxAccess;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_USER')]
class ProfileController extends AbstractController
{
    #[Route('/profile', name: 'app_profile', methods: ['GET'])]
    public function index(Request $request, DemoMailboxAccess $mailbox): Response
    {
        return $this->render('profile/index.html.twig', [
            'user' => $this->getUser(),
            'mailbox_available' => $mailbox->available($request),
        ]);
    }

    #[Route('/profile/weryfikacja', name: 'app_two_factor_request', methods: ['POST'])]
    public function requestChange(Request $request, DemoMailboxAccess $mailbox, UserPasswordHasherInterface $hasher): Response
    {
        if (!$mailbox->available($request)) {
            throw $this->createNotFoundException();
        }
        if (!$this->isCsrfTokenValid('two_factor_change', $request->request->getString('_csrf_token'))) {
            throw $this->createAccessDeniedException();
        }

        /** @var User $user */
        $user = $this->getUser();
        if ($user->isTwoFactorEnabled() && !$hasher->isPasswordValid($user, $request->request->getString('password'))) {
            $this->addFlash('two_factor_error', 'Podaj poprawne hasło, aby wyłączyć weryfikację.');

            return $this->redirectToRoute('app_profile');
        }

        $request->getSession()->set('demo_two_factor_change', [
            'id' => $user->getId(),
            'email' => $user->getEmail(),
            'version' => $user->getTrustedTokenVersion(),
            'enable' => !$user->isTwoFactorEnabled(),
            'token' => bin2hex(random_bytes(32)),
            'expires' => time() + 1800,
        ]);
        $this->addFlash('two_factor_pending', 'Potwierdź zmianę w skrzynce');

        return $this->redirectToRoute('app_profile');
    }

    #[Route('/profile/weryfikacja/{token}', name: 'app_two_factor_confirm', requirements: ['token' => '[a-f0-9]{64}'], methods: ['POST'])]
    public function confirmChange(Request $request, string $token, DemoMailboxAccess $mailbox, EntityManagerInterface $entityManager): Response
    {
        if (!$mailbox->available($request)) {
            throw $this->createNotFoundException();
        }
        if (!$this->isCsrfTokenValid('two_factor_confirm_'.$token, $request->request->getString('_csrf_token'))) {
            throw $this->createAccessDeniedException();
        }

        /** @var User $user */
        $user = $this->getUser();
        $session = $request->getSession();
        $change = $session->get('demo_two_factor_change');
        if (!$change || $change['id'] !== $user->getId() || $change['version'] !== $user->getTrustedTokenVersion()
            || $change['expires'] <= time() || !hash_equals($change['token'], $token)) {
            $this->addFlash('two_factor_error', 'Potwierdzenie jest nieważne lub już wygasło.');

            return $this->redirectToRoute('app_profile');
        }

        $user->setTwoFactorEnabled($change['enable']);
        $entityManager->flush();
        $session->remove('demo_two_factor_change');
        $this->addFlash('two_factor_success', $change['enable'] ? 'Weryfikacja została włączona.' : 'Weryfikacja została wyłączona.');

        return $this->redirectToRoute('app_profile');
    }
}

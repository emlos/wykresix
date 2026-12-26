<?php

namespace App\Controller;

use App\Entity\User;
use App\Repository\UserRepository;
use App\Security\GoogleOAuth;
use App\Service\DemoMailboxAccess;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormError;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\Validator\Constraints as Assert;

#[IsGranted('ROLE_USER')]
class ProfileController extends AbstractController
{
    #[Route('/profile', name: 'app_profile', methods: ['GET'])]
    public function index(Request $request, DemoMailboxAccess $mailbox, GoogleOAuth $google): Response
    {
        return $this->render('profile/index.html.twig', [
            'user' => $this->getUser(),
            'mailbox_available' => $mailbox->available($request),
            'google_available' => $google->isConfigured() && $google->matchesRedirect($request),
        ]);
    }

    #[Route('/profile/nazwa-uzytkownika', name: 'app_profile_username', methods: ['GET', 'POST'])]
    public function username(Request $request, UserRepository $users, EntityManagerInterface $entityManager): Response
    {
        /** @var User $user */
        $user = $this->getUser();
        $oldName = $user->getUsername();
        $form = $this->createFormBuilder(['username' => $oldName], ['csrf_token_id' => 'profile_username'])
            ->add('username', TextType::class, [
                'label' => 'Nowa nazwa użytkownika',
                'attr' => ['maxlength' => 180, 'autocomplete' => 'username'],
                'constraints' => [
                    new Assert\NotBlank(message: 'Podaj nazwę użytkownika.'),
                    new Assert\Length(max: 180, maxMessage: 'Nazwa użytkownika może mieć najwyżej 180 znaków.'),
                ],
            ])->getForm();
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $name = $form->get('username')->getData();
            $taken = 'Ta nazwa użytkownika jest już zajęta.';
            if ($name !== $oldName && $users->findOneBy(['username' => $name])) {
                $form->get('username')->addError(new FormError($taken));
            } else {
                $user->setUsername($name);
                try {
                    $entityManager->flush();
                    $this->addFlash('profile_success', 'Nazwa użytkownika została zapisana.');

                    return $this->redirectToRoute('app_profile');
                } catch (UniqueConstraintViolationException) {
                    $user->setUsername($oldName);
                    $form->get('username')->addError(new FormError($taken));
                }
            }
        }

        return $this->render('profile/username.html.twig', ['form' => $form]);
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
        if ($user->isTwoFactorEnabled() && !$this->canDisableTwoFactor($user, $request, $hasher)) {
            $this->addFlash('two_factor_error', $user->hasLocalPassword()
                ? 'Podaj poprawne hasło, aby wyłączyć weryfikację.'
                : 'Zaloguj się ponownie przez Google, aby wyłączyć weryfikację.');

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

    private function canDisableTwoFactor(User $user, Request $request, UserPasswordHasherInterface $hasher): bool
    {
        if ($user->hasLocalPassword()) {
            return $hasher->isPasswordValid($user, $request->request->getString('password'));
        }

        $verified = $request->getSession()->get('google_verified');

        return $verified && $verified['email'] === $user->getEmail() && $verified['at'] > time() - 300;
    }
}

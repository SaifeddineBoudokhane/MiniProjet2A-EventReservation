<?php
namespace App\Controller;

use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Authentication\AuthenticationUtils;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class SecurityController extends AbstractController
{
    #[Route('/login', name: 'app_login')]
    public function login(AuthenticationUtils $authenticationUtils): Response
    {
        if ($this->getUser()) {
            return $this->redirectToRoute('app_events');
        }

        $error = $authenticationUtils->getLastAuthenticationError();
        $lastUsername = $authenticationUtils->getLastUsername();

        return $this->render('security/login.html.twig', [
            'last_username' => $lastUsername,
            'error' => $error,
        ]);
    }

    #[Route('/logout', name: 'app_logout')]
    public function logout(): void {}

    #[Route('/register', name: 'app_register', methods: ['GET', 'POST'])]
    public function register(
        Request $request,
        UserPasswordHasherInterface $passwordHasher,
        EntityManagerInterface $entityManager
    ): Response {
        if ($this->getUser()) {
            return $this->redirectToRoute('app_events');
        }

        $error = null;

        if ($request->isMethod('POST')) {
            $username = trim((string) $request->request->get('username'));
            $password = (string) $request->request->get('password');
            $confirm = (string) $request->request->get('confirm_password');

            if ($username === '' || $password === '' || $confirm === '') {
                $error = 'All fields are required.';
            } elseif ($password !== $confirm) {
                $error = 'Passwords do not match.';
            } elseif ($entityManager->getRepository(User::class)->findOneBy(['username' => $username])) {
                $error = 'Username is already taken.';
            } else {
                $user = new User();
                $user->setUsername($username);
                $hashed = $passwordHasher->hashPassword($user, $password);
                $user->setPassword($hashed);
                $entityManager->persist($user);
                $entityManager->flush();

                $this->addFlash('success', 'Account created. You can now sign in.');
                return $this->redirectToRoute('app_login');
            }
        }

        return $this->render('security/register.html.twig', [
            'error' => $error,
            'last_username' => $request->request->get('username', ''),
        ]);
    }
}
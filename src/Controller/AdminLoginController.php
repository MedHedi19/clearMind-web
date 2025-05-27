<?php

namespace App\Controller;

use App\Entity\Admin;
use App\Service\PasswordResetService;
use Doctrine\ORM\EntityManagerInterface;
use KnpU\OAuth2ClientBundle\Client\ClientRegistry;
use League\OAuth2\Client\Provider\Exception\IdentityProviderException;
use League\OAuth2\Client\Provider\GoogleUser;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\Session\SessionInterface;
use Symfony\Component\Routing\Annotation\Route;

final class AdminLoginController extends AbstractController
{
    #[Route('/admin/adminLogin', name: 'app_admin_login')]
    public function login(Request $request, EntityManagerInterface $em, SessionInterface $session): Response
    {
        $error = null;

        if ($request->isMethod('POST')) {
            $username = $request->request->get('username');
            $password = $request->request->get('password');

            $admin = $em->getRepository(Admin::class)->findOneBy(['username' => $username]);

            if ($admin && $admin->getPassword() === $password) {
                $session->set('admin', [
                    'admin_id' => $admin->getAdmin_id(),
                    'username' => $admin->getUsername(),
                ]);
                return $this->redirectToRoute('app_admin_dashboard');
            }

            $error = 'Invalid username or password.';
        }

        return $this->render('admin_login/index.html.twig', [
            'error' => $error,
        ]);
    }

    #[Route('/admin/logout', name: 'app_admin_logout')]
    public function logout(SessionInterface $session): Response
    {
        $session->remove('admin');
        return $this->redirectToRoute('app_admin_login');
    }

    #[Route('/admin/connect/google', name: 'app_admin_connect_google')]
public function connectGoogle(ClientRegistry $clientRegistry): Response
{
    $redirectUri = $this->generateUrl('app_admin_connect_google_check', [], true);
    return $clientRegistry->getClient('google_admin')->redirect(['email', 'profile'], [], [
        'redirect_uri' => $redirectUri
    ]);
}

#[Route('/admin/connect/google/check', name: 'app_admin_connect_google_check')]
public function connectGoogleCheck(Request $request, ClientRegistry $clientRegistry, EntityManagerInterface $em, SessionInterface $session): Response
{
    $client = $clientRegistry->getClient('google_admin');
    // Rest of the code remains the same
    try {
        /** @var GoogleUser $user */
        $user = $client->fetchUser();

        $email = $user->getEmail();
        $admin = $em->getRepository(Admin::class)->findOneBy(['email' => $email]);

        if (!$admin) {
            $admin = new Admin();
            $admin->setEmail($email);
            $admin->setUsername($user->getName() ?? $email);
            $admin->setFull_name($user->getName());
            $admin->setPassword('google_oauth_' . uniqid());
            $admin->setGender('unknown');
            $admin->setDate(new \DateTime());
            $admin->setImage($user->getAvatar() ?? 'default_image.jpg');
            $em->persist($admin);
            $em->flush();
        }

        $session->set('admin', [
            'admin_id' => $admin->getAdmin_id(),
            'username' => $admin->getUsername(),
        ]);

        return $this->redirectToRoute('app_admin_dashboard');
    } catch (IdentityProviderException $e) {
        return $this->redirectToRoute('app_admin_login', ['error' => $e->getMessage()]);
    }
}

    #[Route('/admin/forgot-password', name: 'app_admin_forgot_password', methods: ['POST'])]
    public function forgotPassword(Request $request, PasswordResetService $passwordResetService): Response
    {
        $email = $request->request->get('email');
        $result = $passwordResetService->resetPassword($email, Admin::class);

        return $this->json($result);
    }
}
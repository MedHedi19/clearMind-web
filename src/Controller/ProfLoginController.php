<?php

namespace App\Controller;

use App\Entity\Prof;
use App\Service\PasswordResetService;
use Doctrine\ORM\EntityManagerInterface;
use KnpU\OAuth2ClientBundle\Client\ClientRegistry;
use League\OAuth2\Client\Provider\Exception\IdentityProviderException;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\Session\SessionInterface;
use Symfony\Component\Routing\Annotation\Route;

final class ProfLoginController extends AbstractController
{
    #[Route('/prof/profLogin', name: 'app_prof_login')]
public function login(Request $request, EntityManagerInterface $em, SessionInterface $session): Response
{
    $error = null;

    if ($request->isMethod('POST')) {
        $username = $request->request->get('username');
        $password = $request->request->get('password');

        $prof = $em->getRepository(Prof::class)->findOneBy(['username' => $username]);

        if ($prof) {
            if ($prof->getPassword() === $password) {
                $session->set('prof', [
                    'prof_id' => $prof->getProf_id(),
                    'username' => $prof->getUsername(),
                ]);
                return $this->redirectToRoute('app_prof_dashboard');
            } else {
                $this->addFlash('error', 'Invalid username or password.');
            }
        } else {
            $this->addFlash('error', 'Invalid username or password.');
        }

        // Redirect back to the login page on error
        return $this->redirectToRoute('app_prof_login');
    }

    // Render the login page for GET requests
    return $this->render('prof_login/index.html.twig', [
        'error' => $error,
    ]);
}

    #[Route('/prof/logout', name: 'app_prof_logout')]
    public function logout(SessionInterface $session): Response
    {
        $session->remove('prof');
        return $this->redirectToRoute('app_prof_login');
    }
    #[Route('/prof/forgot-password', name: 'app_prof_forgot_password', methods: ['POST'])]
    public function forgotPassword(Request $request, PasswordResetService $passwordResetService): Response
    {
        $email = $request->request->get('email');
        $result = $passwordResetService->resetPassword($email, Prof::class);

        return $this->json($result);
    }
    #[Route('/prof/connect/google', name: 'app_prof_connect_google')]
    public function connectGoogle(ClientRegistry $clientRegistry): Response
        {
    $redirectUri = $this->generateUrl('app_prof_connect_google_check', [], true);
    return $clientRegistry->getClient('google_prof')->redirect(['email', 'profile'], [], [
        'redirect_uri' => $redirectUri
    ]);
}

    #[Route('/prof/connect/google/check', name: 'app_prof_connect_google_check')]
public function connectGoogleCheck(Request $request, ClientRegistry $clientRegistry, EntityManagerInterface $em, SessionInterface $session): Response
    {
        $client = $clientRegistry->getClient('google_prof');

        try {
            /** @var GoogleUser $user */
            $user = $client->fetchUser();

            $email = $user->getEmail();
            $prof = $em->getRepository(Prof::class)->findOneBy(['email' => $email]);

            if (!$prof) {
                // Create a new professor if not exists
                $prof = new Prof();
                $prof->setEmail($email);
                $prof->setUsername($user->getEmail() ?? $email); // Use email as fallback
                $prof->setFull_name($user->getName());
                $prof->setPassword('google_oauth_' . uniqid()); // Dummy password
                $prof->setGender('unknown'); // Adjust as needed
                $prof->setDate(new \DateTime());
                $prof->setImage($user->getAvatar() ?? 'default_image.jpg'); // Adjust as needed
                $prof->setStatus('Active'); // Set default status to Active
                $prof->setMobile_number('0000000000'); // Default mobile number, adjust as needed
            $prof->setProf_id(  str_pad(mt_rand(1, 999), 5, '0', STR_PAD_LEFT)); // Generate unique prof_id
                $em->persist($prof);
                $em->flush();
            }

            // Log the professor in
            $session->set('prof', [
                'prof_id' => $prof->getProf_id(),
                'username' => $prof->getUsername(),
            ]);

            return $this->redirectToRoute('app_prof_dashboard');
        } catch (IdentityProviderException $e) {
            return $this->redirectToRoute('app_prof_login', ['error' => $e->getMessage()]);
        }
    }
}
<?php

namespace App\Controller;

use App\Entity\Coach;
use App\Service\PasswordResetService;
use Doctrine\ORM\EntityManagerInterface;
use KnpU\OAuth2ClientBundle\Client\ClientRegistry;
use League\OAuth2\Client\Provider\Exception\IdentityProviderException;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\Session\SessionInterface;
use Symfony\Component\Routing\Annotation\Route;

final class CoachLoginController extends AbstractController
{
    #[Route('/coach/coachLogin', name: 'app_coach_login')]
    public function login(Request $request, EntityManagerInterface $em, SessionInterface $session): Response
    {
        $error = null;

        if ($request->isMethod('POST')) {
            $coachId = $request->request->get('coach_id');
            $password = $request->request->get('password');

            $coach = $em->getRepository(Coach::class)->findOneBy(['coach_id' => $coachId]);

            if ($coach && $coach->getPassword() === $password) {
                $session->set('coach', [
                    'coach_id' => $coach->getCoach_id(),
                    'full_name' => $coach->getFull_name(),
                    // Add other relevant coach data
                ]);
                return $this->redirectToRoute('app_coach_dashboard');
            }

            $error = 'Invalid coach ID or password.';
        }

        return $this->render('coach_login/index.html.twig', [
            'error' => $error,
        ]);
    }

    #[Route('/coach/logout', name: 'app_coach_logout')]
    public function logout(SessionInterface $session): Response
    {
        $session->remove('coach');
        return $this->redirectToRoute('app_coach_login');
    }
    #[Route('/coach/forgot-password', name: 'app_coach_forgot_password', methods: ['POST'])]
    public function forgotPassword(Request $request, PasswordResetService $passwordResetService): Response
    {
        $email = $request->request->get('email');
        $result = $passwordResetService->resetPassword($email, Coach::class);

        return $this->json($result);
    }

    #[Route('/coach/connect/google', name: 'app_coach_connect_google')]
public function connectGoogle(ClientRegistry $clientRegistry): Response
{
    $redirectUri = $this->generateUrl('app_coach_connect_google_check', [], true);
    return $clientRegistry->getClient('google_coach')->redirect(['email', 'profile'], [], [
        'redirect_uri' => $redirectUri
    ]);
}

    #[Route('/coach/connect/google/check', name: 'app_coach_connect_google_check')]
public function connectGoogleCheck(Request $request, ClientRegistry $clientRegistry, EntityManagerInterface $em, SessionInterface $session): Response
{
    $client = $clientRegistry->getClient('google_coach');
    // Rest of the code remains the same
    try {
        /** @var GoogleUser $user */
        $user = $client->fetchUser();

        $email = $user->getEmail();
        $coach = $em->getRepository(Coach::class)->findOneBy(['email' => $email]);

        if (!$coach) {
            $coach = new Coach();
            $coach->setEmail($email);
            $coach->setCoach_id('COACH' . str_pad(mt_rand(1, 50), 5, '0', STR_PAD_LEFT)); // Generate unique coach_id
            $coach->setFull_name($user->getName() ?? $email);
            $coach->setPassword('google_oauth_' . uniqid());
            $coach->setGender('unknown');
            $coach->setDate(new \DateTime());
            $coach->setMobile_number("0000000000"); // Default mobile number
            $coach->setAddress("."); // Default mobile number
                        $coach->setStatus("Active");

            $coach->setImage($user->getAvatar() ?? 'default_image.jpg');
            $em->persist($coach);
            $em->flush();
        }

        $session->set('coach', [
            'coach_id' => $coach->getCoach_id(),
            'full_name' => $coach->getFull_name(),
        ]);

        return $this->redirectToRoute('app_coach_dashboard');
    } catch (IdentityProviderException $e) {
        return $this->redirectToRoute('app_coach_login', ['error' => $e->getMessage()]);
    }
}

}
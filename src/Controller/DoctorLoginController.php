<?php

namespace App\Controller;

use App\Entity\Doctor;
use Doctrine\ORM\EntityManagerInterface;
use KnpU\OAuth2ClientBundle\Client\ClientRegistry;
use League\OAuth2\Client\Provider\GoogleUser;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\Session\SessionInterface;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Core\Security;

final class DoctorLoginController extends AbstractController
{
    #[Route('/doctor/doctorLogin', name: 'app_doctor_login')]
    public function login(Request $request, EntityManagerInterface $em, SessionInterface $session): Response
    {
        $error = null;

        if ($request->isMethod('POST')) {
            $doctorId = $request->request->get('doctor_id');
            $password = $request->request->get('password');

            $doctor = $em->getRepository(Doctor::class)->findOneBy(['doctor_id' => $doctorId]);

            if ($doctor && $doctor->getPassword() === $password) {
                $session->set('doctor_id', $doctor->getId());
                return $this->redirectToRoute('app_doctor_dashboard'); // Make sure this route exists
            }

            $error = 'Invalid Doctor ID or password.';
        }

        return $this->render('doctor_login/index.html.twig', [
            'error' => $error,
        ]);
    }

    #[Route('/doctor/auth/google', name: 'app_doctor_google_login')]
    public function googleLogin(ClientRegistry $clientRegistry): Response
    {
        if ($this->getUser() instanceof Doctor) {
            return $this->redirectToRoute('app_doctor_dashboard');
        }

        return $clientRegistry
            ->getClient('google')
            ->redirect(['email', 'profile'], []);
    }

    #[Route('/doctor/auth/google/check', name: 'app_doctor_google_check')]
    public function googleCheck(
        ClientRegistry $clientRegistry,
        EntityManagerInterface $em,
        Security $security
    ): Response {
        if ($this->getUser() instanceof Doctor) {
            return $this->redirectToRoute('app_doctor_dashboard');
        }

        try {
            $client = $clientRegistry->getClient('google');
            /** @var GoogleUser $googleUser */
            $googleUser = $client->fetchUser();

            $doctor = $em->getRepository(Doctor::class)
                ->findOneBy(['email' => $googleUser->getEmail()]);

            if ($doctor->getEmail() != null && $doctor->getEmail() != "") {
                $this->addFlash('error', 'No doctor account found for this Google email.');
                return $this->redirectToRoute('app_doctor_login');
            }

            // Authenticate the user
            return $this->redirectToRoute('app_doctor_dashboard');

        } catch (\Exception $e) {
            $this->addFlash('error', 'Google login failed: '.$e->getMessage());
            return $this->redirectToRoute('app_doctor_login');
        }
    }

    #[Route('/doctor/logout', name: 'app_doctor_logout')]
    public function logout(): void
    {
        throw new \LogicException('This will be intercepted by the logout key on your firewall.');
    }
}
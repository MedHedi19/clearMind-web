<?php

namespace App\Controller;

use App\Entity\Doctor;
use App\Service\PasswordResetService;
use Doctrine\ORM\EntityManagerInterface;
use KnpU\OAuth2ClientBundle\Client\ClientRegistry;
use League\OAuth2\Client\Provider\Exception\IdentityProviderException;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\Session\SessionInterface;
use Symfony\Component\Routing\Annotation\Route;

final class DoctorLoginController extends AbstractController
{
        #[Route('/doctor/doctorLogin', name: 'app_doctor_login')]
public function login(Request $request, EntityManagerInterface $em, SessionInterface $session): Response
{
    $error = null;

    if ($request->isMethod('POST')) {
        $doctor_id = $request->request->get('doctor_id');
        $password = $request->request->get('password');

        $doctor = $em->getRepository(Doctor::class)->findOneBy(['doctor_id' => $doctor_id]);

        if ($doctor) {
            if ($doctor->getPassword() === $password) {
                $session->set('doctor', [
                    'doctor_id' => $doctor->getDoctor_id(),
                    'full_name' => $doctor->getFull_name(),
                ]);
                return $this->redirectToRoute('app_doctor_dashboard');
            } else {
                $this->addFlash('error', 'Invalid username or password.');
            }
        } else {
            $this->addFlash('error', 'Invalid username or password.');
        }

        // Redirect back to the login page on error
        return $this->redirectToRoute('app_doctor_login');
    }

    // Render the login page for GET requests
    return $this->render('doctor_login/index.html.twig', [
        'error' => $error,
    ]);
}
#[Route('/doctor/logout', name: 'app_doctor_logout')]
    public function logout(SessionInterface $session): Response
    {
        $session->remove('doctor');
        return $this->redirectToRoute('app_doctor_login');
    }

     #[Route('/doctor/forgot-password', name: 'app_doctor_forgot_password', methods: ['POST'])]
    public function forgotPassword(Request $request, PasswordResetService $passwordResetService): Response
    {
        $email = $request->request->get('email');
        $result = $passwordResetService->resetPassword($email, Doctor::class);

        return $this->json($result);
    }
    #[Route('/doctor/connect/google', name: 'app_doctor_connect_google')]

    public function connectGoogle(ClientRegistry $clientRegistry): Response
{
    $redirectUri = $this->generateUrl('app_doctor_connect_google_check', [], true);
    return $clientRegistry->getClient('google_doctor')->redirect(['email', 'profile'], [], [
        'redirect_uri' => $redirectUri
    ]);
}

    #[Route('/doctor/connect/google/check', name: 'app_doctor_connect_google_check')]
public function connectGoogleCheck(Request $request, ClientRegistry $clientRegistry, EntityManagerInterface $em, SessionInterface $session): Response
{
    $client = $clientRegistry->getClient('google_doctor');
    // Rest of the code remains the same
    try {
        /** @var GoogleUser $user */
        $user = $client->fetchUser();

        $email = $user->getEmail();
        $doctor = $em->getRepository(Doctor::class)->findOneBy(['email' => $email]);

        if (!$doctor) {
            $doctor = new Doctor();
            $doctor->setEmail($email);
            $doctor->setDoctor_id('DOCTOR' . str_pad(mt_rand(1, 50), 5, '0', STR_PAD_LEFT)); // Generate unique doctor_id
            $doctor->setFull_name($user->getName() ?? $email);
            $doctor->setPassword('google_oauth_' . uniqid());
            $doctor->setGender('unknown');
            $doctor->setSpecialized('psy');
            $doctor->setDate(new \DateTime());
            $doctor->setMobile_number("0000000000"); // Default mobile number
            $doctor->setAddress("."); // Default mobile number
                        $doctor->setStatus("Active");

            $doctor->setImage($user->getAvatar() ?? 'default_image.jpg');
            $em->persist($doctor);
            $em->flush();
        }

        $session->set('doctor', [
            'doctor_id' => $doctor->getDoctor_id(),
            'full_name' => $doctor->getFull_name(),
        ]);

        return $this->redirectToRoute('app_doctor_dashboard');
    } catch (IdentityProviderException $e) {
        return $this->redirectToRoute('app_doctor_login', ['error' => $e->getMessage()]);
    }
}

}
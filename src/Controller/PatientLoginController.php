<?php

namespace App\Controller;

use App\Entity\Patient;
use App\Service\PasswordResetService;
use Doctrine\ORM\EntityManagerInterface;
use KnpU\OAuth2ClientBundle\Client\ClientRegistry;
use League\OAuth2\Client\Provider\Exception\IdentityProviderException;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\HttpFoundation\Session\SessionInterface;

class PatientLoginController extends AbstractController
{
    #[Route('/patient/patientLogin', name: 'app_patient_login')]
    public function login(Request $request, EntityManagerInterface $em, SessionInterface $session): Response
    {
        $error = null;

        if ($request->isMethod('POST')) {
            $patientId = $request->request->get('patient_id');
            $password = $request->request->get('password');

            $patient = $em->getRepository(Patient::class)->findOneBy(['patient_id' => $patientId]);

            if ($patient && $patient->getPassword() === $password) {
                // Store patient ID and name in session
                $session->set('patient', [
                    'id' => $patient->getId(),
                    'full_name' => $patient->getFull_name(),
                    'patient_id' => $patient->getPatient_Id(),
                ]);
                return $this->redirectToRoute('app_patient_dashboard');
            }

            $error = 'Invalid patient ID or password.';
        }

        return $this->render('patient_login/index.html.twig', [
            'error' => $error,
        ]);
    }

    #[Route('/patient/logout', name: 'app_patient_logout')]
    public function logout(SessionInterface $session): Response
    {
        $session->remove('patient');
        return $this->redirectToRoute('app_patient_login');
    }


#[Route('/patient/connect/google', name: 'app_patient_connect_google')]
    public function connectGoogle(ClientRegistry $clientRegistry): Response
        {
    $redirectUri = $this->generateUrl('app_patient_connect_google_check', [], true);
    return $clientRegistry->getClient('google_patient')->redirect(['email', 'profile'], [], [
        'redirect_uri' => $redirectUri
    ]);
}

    #[Route('/patient/connect/google/check', name: 'app_patient_connect_google_check')]
public function connectGoogleCheck(Request $request, ClientRegistry $clientRegistry, EntityManagerInterface $em, SessionInterface $session): Response
    {
        $client = $clientRegistry->getClient('google_patient');

        try {
            /** @var GoogleUser $user */
            $user = $client->fetchUser();

            $email = $user->getEmail();
            $patient = $em->getRepository(Patient::class)->findOneBy(['email' => $email]);

            if (!$patient) {
                // Create a new patient if not exists
                $patient = new Patient();
                $patient->setEmail($email);
                $patient->setFull_name($user->getName());
                $patient->setPassword('google_oauth_' . uniqid()); // Dummy password
                $patient->setGender('unknown'); // Adjust as needed
                $patient->setDate(new \DateTime());
                $patient->setImage($user->getAvatar() ?? 'default_image.jpg'); // Adjust as needed
                $patient->setStatus('Active'); // Set default status to Active
                $patient->setMobile_number('0000000000'); // Default mobile number, adjust as needed
            $patient->setPatient_id(  str_pad(mt_rand(1, 999), 5, '0', STR_PAD_LEFT)); // Generate unique patient_id
                $em->persist($patient);
                $em->flush();
            }

            // Log the professor in
            $session->set('patient', [
                'patient_id' => $patient->getPatient_id(),
            ]);

            return $this->redirectToRoute('app_prof_dashboard');
        } catch (IdentityProviderException $e) {
            return $this->redirectToRoute('app_prof_login', ['error' => $e->getMessage()]);
        }
    }


    #[Route('/patient/forgot-password', name: 'app_patient_forgot_password', methods: ['POST'])]
    public function forgotPassword(Request $request, PasswordResetService $passwordResetService): Response
    {
        $email = $request->request->get('email');
        $result = $passwordResetService->resetPassword($email, Patient::class);

        return $this->json($result);
    }
}
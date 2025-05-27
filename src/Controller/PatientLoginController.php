<?php

namespace App\Controller;

use App\Entity\Patient;
use App\Service\PasswordResetService;
use Doctrine\ORM\EntityManagerInterface;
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
    #[Route('/patient/forgot-password', name: 'app_patient_forgot_password', methods: ['POST'])]
    public function forgotPassword(Request $request, PasswordResetService $passwordResetService): Response
    {
        $email = $request->request->get('email');
        $result = $passwordResetService->resetPassword($email, Patient::class);

        return $this->json($result);
    }
}
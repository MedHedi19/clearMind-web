<?php

namespace App\Controller;
use App\Entity\Patient;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\HttpFoundation\Session\SessionInterface;
final class PatientDashboardController extends AbstractController
{
    #[Route('/patient/patientDashboard', name: 'app_patient_dashboard')]
    public function dashboard(SessionInterface $session): Response
    {
        // Get patient data from session
        $patient = $session->get('patient', []);

        // Redirect to login if not authenticated
        if (!$patient) {
            return $this->redirectToRoute('app_patient_login');
        }

        return $this->render('patient_dashboard/index.html.twig', [
            'patient' => $patient,
        ]);
    }
    #[Route('/patient/patientDashboard/{section}', name: 'app_patient_dashboard_section')]
    public function loadSection(string $section, SessionInterface $session, EntityManagerInterface $em): Response
    {
        $patient = $session->get('patient', []);
        if (!$patient) {
            return $this->redirectToRoute('app_patient_login');
        }

        // Fetch patient records for the "home" section
        $patientRecords = [];
        if ($section === 'home') {
            $patientRecords = $em->getRepository(Patient::class)->findBy([
                'patient_id' => $patient['patient_id'] ?? null,
                'date_delete' => null,
            ]);
        }


        
        $template = match ($section) {
            'home' => 'patient_dashboard/_home.html.twig',
            'staff' => 'patient_dashboard/_staff.html.twig',
            'appointments' => 'patient_dashboard/_appointments.html.twig',
            'games' => 'patient_dashboard/_games.html.twig',
            'settings' => 'patient_dashboard/_settings.html.twig',
            'payments' => 'patient_dashboard/_payments.html.twig',
            default => throw $this->createNotFoundException('Section not found'),
        };

        return $this->render($template, [
            'patient' => $patient,
            'patient_records' => $patientRecords,
        ]);
    }
   
}
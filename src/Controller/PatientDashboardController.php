<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class PatientDashboardController extends AbstractController
{
    #[Route('/patient/patientDashboard', name: 'app_patient_dashboard')]
    public function index(): Response
    {
        return $this->render('patient_dashboard/index.html.twig', [
            'controller_name' => 'PatientDashboardController',
        ]);
    }

    #[Route('/patient/patientDashboard/home', name: 'app_patient_dashboard_home')]
    public function home(): Response
    {
        return $this->render('patient_dashboard/_home.html.twig');
    }

    #[Route('/patient/patientDashboard/staff', name: 'app_patient_dashboard_staff')]
    public function staff(): Response
    {
        return $this->render('patient_dashboard/_staff.html.twig');
    }

    #[Route('/patient/patientDashboard/appointments', name: 'app_patient_dashboard_appointments')]
    public function appointments(): Response
    {
        return $this->render('patient_dashboard/_appointments.html.twig');
    }

    #[Route('/patient/patientDashboard/games', name: 'app_patient_dashboard_games')]
    public function games(): Response
    {
        return $this->render('patient_dashboard/_games.html.twig');
    }

    #[Route('/patient/patientDashboard/settings', name: 'app_patient_dashboard_settings')]
    public function settings(): Response
    {
        return $this->render('patient_dashboard/_settings.html.twig');
    }

    #[Route('/patient/patientDashboard/payments', name: 'app_patient_dashboard_payments')]
    public function payments(): Response
    {
        return $this->render('patient_dashboard/_payments.html.twig');
    }
}
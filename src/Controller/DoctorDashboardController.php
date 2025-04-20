<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class DoctorDashboardController extends AbstractController
{
    #[Route('/doctor/doctorDashboard', name: 'app_doctor_dashboard')]
    public function index(): Response
    {
        return $this->render('doctor_dashboard/index.html.twig', [
            'controller_name' => 'DoctorDashboardController',
        ]);
    }
}
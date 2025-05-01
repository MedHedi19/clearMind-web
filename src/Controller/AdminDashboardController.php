<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\HttpFoundation\Session\SessionInterface;
use Doctrine\ORM\EntityManagerInterface;
use App\Entity\Admin;

final class AdminDashboardController extends AbstractController
{
    #[Route('/admin/adminDashboard', name: 'app_admin_dashboard')]
    public function dashboard(SessionInterface $session): Response
    {
        // Get admin data from session
        $admin = $session->get('admin', []);

        // Redirect to login if not authenticated
        if (!$admin) {
            return $this->redirectToRoute('app_admin_login');
        }

        return $this->render('admin_dashboard/index.html.twig', [
            'admin' => $admin,
        ]);
    }
    #[Route('/admin/adminDashboard/{section}', name: 'app_admin_dashboard_section')]
    public function loadSection(string $section, SessionInterface $session, EntityManagerInterface $em): Response
    {
        $admin = $session->get('admin', []);
        if (!$admin) {
            return $this->redirectToRoute('app_admin_login');
        }




        
        $template = match ($section) {
            'home' => 'admin_dashboard/_home.html.twig',
            'staff' => 'admin_dashboard/_staff.html.twig',
            'appointments' => 'admin_dashboard/_appointments.html.twig',
            'patients' => 'admin_dashboard/_patients.html.twig',
            'settings' => 'admin_dashboard/_settings.html.twig',
            'payments' => 'admin_dashboard/_payments.html.twig',
            default => throw $this->createNotFoundException('Section not found'),
        };

        return $this->render($template, [
            'admin' => $admin,
        ]);
    }
}
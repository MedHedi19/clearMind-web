<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\HttpFoundation\Session\SessionInterface;
use Doctrine\ORM\EntityManagerInterface;
use App\Entity\Admin;
use App\Entity\Doctor;
use App\Entity\Appointment;
use App\Entity\Patient;
use Symfony\Component\HttpFoundation\Request;
use Psr\Log\LoggerInterface;

final class AdminDashboardController extends AbstractController
{
    private $logger;

    public function __construct(LoggerInterface $logger)
    {
        $this->logger = $logger;
    }

    #[Route('/admin/adminDashboard', name: 'app_admin_dashboard')]
    public function dashboard(SessionInterface $session): Response
    {
        
    
        $admin = $session->get('admin', []);

        if (!$admin) {
            $this->logger->warning('No admin data in session, redirecting to login');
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
            $this->logger->warning('No admin data in session, redirecting to login');
            return $this->redirectToRoute('app_admin_login');
        }

        $fullAdmin = null;
        if ($section === 'settings') {
            $adminId = $admin['admin_id'];
            $fullAdmin = $em->getRepository(Admin::class)->find($adminId);
            if (!$fullAdmin) {
                $this->logger->error('Admin ID ' . $adminId . ' not found for settings section');
            }
        }

        $doctors = [];
        $appointments = [];
        $patients = [];
        if ($section === 'staff') {
            $doctors = $em->getRepository(Doctor::class)->findBy(['status' => 'Active']);
        } elseif ($section === 'home') {
            $doctors = $em->getRepository(Doctor::class)->findBy(['status' => 'Active']);
        }  elseif ($section === 'appointments') {
            $appointments = $em->getRepository(Appointment::class)->findBy(['date_delete' => null]);
        } elseif ($section === 'patients') {
            $patients = $em->getRepository(Patient::class)->findBy(['status' => 'Active']); // Fetch active patients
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
            'admin' => $fullAdmin ?: $admin,
            'doctors' => $doctors,
            'appointments' => $appointments,
            'patients' => $patients, // Pass patients to the template
        ]);
    }

    #[Route('/admin/update-profile', name: 'app_admin_update_profile', methods: ['POST'])]
    public function updateProfile(Request $request, SessionInterface $session, EntityManagerInterface $em): Response
    {
        $adminData = $session->get('admin', []);
        if (!$adminData) {
            $this->logger->warning('No admin data in session, redirecting to login');
            return $this->redirectToRoute('app_admin_login');
        }
        $adminId = $adminData['admin_id'];

        $admin = $em->getRepository(Admin::class)->find($adminId);
        if (!$admin) {
            $this->logger->error('Admin ID ' . $adminId . ' not found');
            return $this->redirectToRoute('app_admin_login');
        }

        $fullName = $request->request->get('full_name');
        $username = $request->request->get('username');
        $email = $request->request->get('email');
        $gender = $request->request->get('gender');
        $password = $request->request->get('password');

        if ($fullName !== null) {
            $admin->setFull_name($fullName);
        }
        if ($username !== null) {
            $admin->setUsername($username);
        }
        if ($email !== null) {
            $admin->setEmail($email);
        }
        if ($gender !== null) {
            $admin->setGender($gender);
        }
        if ($password !== null && $password !== '') {
            $admin->setPassword($password);
            $this->logger->info('Password updated for admin ID ' . $adminId);
        }

        try {
            $em->persist($admin);
            $em->flush();
            $this->logger->info('Profile updated for admin ID ' . $adminId);
        } catch (\Exception $e) {
            $this->logger->error('Failed to update profile for admin ID ' . $adminId . ': ' . $e->getMessage());
            throw $e;
        }

        $session->set('admin', [
            'admin_id' => $admin->getAdmin_id(),
            'full_name' => $admin->getFull_name(),
            'username' => $admin->getUsername(),
            'email' => $admin->getEmail(),
        ]);

        return $this->redirectToRoute('app_admin_dashboard_section', ['section' => 'settings']);
    }
#[Route('/appointment/{id}/edit', name: 'app_appointment_edit')]
public function editAppointmnt(Request $request, Appointment $appointment, EntityManagerInterface $entityManager): Response
{
    if ($request->isMethod('POST')) {
    $appointment->setName($request->request->get('name'));
    $appointment->setGender($request->request->get('gender'));
    $appointment->setMobile_number($request->request->get('mobile_number'));
    $appointment->setDescription($request->request->get('description'));
    $appointment->setStatus($request->request->get('status'));
    $appointment->setDate_modify(new \DateTime());

    $entityManager->flush();

  return $this->redirect($request->headers->get('referer'));

}


    return $this->render('admin_dashboard/_appointment.html.twig.html.twig', [
        'appointment' => $appointment,
    ]);
}

#[Route('/appointment/{id}', name: 'app_appointment_delete', methods: ['POST'])]
public function deleteAppointmnt(Request $request, Appointment $appointment, EntityManagerInterface $entityManager): Response
{
    if ($this->isCsrfTokenValid('delete' . $appointment->getAppointment_id(), $request->request->get('_token'))) {
        $entityManager->remove($appointment); // Suppression réelle
        $entityManager->flush();
    }
return $this->redirect($request->headers->get('referer'));
}
#[Route('/doctor/{id}', name: 'app_staff_delete', methods: ['POST'])]
public function deleteStaff(Request $request, Doctor $doctor, EntityManagerInterface $entityManager): Response
{
    if ($this->isCsrfTokenValid('delete' . $doctor->getDoctor_id(), $request->request->get('_token'))) {
        $entityManager->remove($doctor); // Suppression réelle
        $entityManager->flush();
    }
return $this->redirect($request->headers->get('referer'));
}

#[Route('/doctor/{id}/edit', name: 'app_staff_edit', methods: ['POST'])]
public function editStaff(Request $request, Doctor $doctor, EntityManagerInterface $entityManager): Response

{
    if ($request->isMethod('POST')) {
    $doctor->setName($request->request->get('name'));
    $doctor->setGender($request->request->get('gender'));
    $doctor->setMobile_number($request->request->get('mobile_number'));
    $doctor->setDescription($request->request->get('description'));
    $doctor->setStatus($request->request->get('status'));
    $doctor->setDate_modify(new \DateTime());

    $entityManager->flush();

  return $this->redirect($request->headers->get('referer'));

}


    return $this->render('admin_dashboard/_staff.html.twig.html.twig', [
        'doctor' => $doctor,
    ]);
}






}
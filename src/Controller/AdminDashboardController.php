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
use App\Entity\Payment;
use Symfony\Component\HttpFoundation\Request;
use Psr\Log\LoggerInterface;
use Symfony\Component\HttpFoundation\File\Exception\FileException;

final class AdminDashboardController extends AbstractController
{
  
    private $logger;
    private $entityManager;

    public function __construct(LoggerInterface $logger, EntityManagerInterface $entityManager)
    {
        $this->logger = $logger;
        $this->entityManager = $entityManager;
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
        $doctors = [];
        $appointments = [];
        $patients = [];
        $paymentData = [];

        if ($section === 'settings') {
            $adminId = $admin['admin_id'];
            $fullAdmin = $em->getRepository(Admin::class)->find($adminId);
            if (!$fullAdmin) {
                $this->logger->error('Admin ID ' . $adminId . ' not found for settings section');
            }
        } elseif ($section === 'staff') {
            $doctors = $em->getRepository(Doctor::class)->findBy(['status' => 'Active']);
        } elseif ($section === 'home') {
            $doctors = $em->getRepository(Doctor::class)->findBy(['status' => 'Active']);
        } elseif ($section === 'appointments') {
            $appointments = $em->getRepository(Appointment::class)->findBy(['date_delete' => null]);
        } elseif ($section === 'patients') {
            $patients = $em->getRepository(Patient::class)->findBy(['status' => 'Active']);
        } elseif ($section === 'payments') {
            $queryBuilder = $em->createQueryBuilder();
            $queryBuilder->select('p', 'pay.total_price', 'pay.date_pay')
                ->from(Patient::class, 'p')
                ->leftJoin(Payment::class, 'pay', 'WITH', 'pay.patient_id = p.patient_id')
                ->where('p.status = :status')
                ->setParameter('status', 'Active');
            $paymentData = $queryBuilder->getQuery()->getResult();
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
            'patients' => $patients,
            'paymentData' => $paymentData,
        ]);
    }

    #[Route('/admin/calculate-price/{patientId}', name: 'app_admin_calculate_price', methods: ['POST'])]
public function calculatePrice(string $patientId, Request $request, SessionInterface $session, EntityManagerInterface $em): Response
{
    $admin = $session->get('admin', []);
    if (!$admin) {
        $this->logger->warning('No admin data in session, redirecting to login');
        return $this->redirectToRoute('app_admin_login');
    }

    $patient = $em->getRepository(Patient::class)->findOneBy(['patient_id' => $patientId]);
    if (!$patient) {
        $this->logger->error('Patient ID ' . $patientId . ' not found');
        $this->addFlash('error', 'Patient not found.');
        return $this->redirectToRoute('app_admin_dashboard_section', ['section' => 'payments']);
    }

    $price = $request->request->get('price');
    $this->logger->info('Received price: ' . $price . ' for patient ID: ' . $patientId);
    if (!$price || !is_numeric($price) || $price <= 0) {
        $this->logger->warning('Invalid price provided for patient ID ' . $patientId);
        $this->addFlash('error', 'Please provide a valid price greater than 0.');
        return $this->redirectToRoute('app_admin_dashboard_section', ['section' => 'payments']);
    }

    try {
        $payment = $em->getRepository(Payment::class)->findOneBy(['patient_id' => $patientId]);
        if (!$payment) {
            $payment = new Payment();
            $payment->setPatient_id((int)$patientId);
            $payment->setDoctor($patient->getDoctor() ?: 'Unknown');
            $payment->setTotal_days(0);
            $payment->setDate(new \DateTime());
            $payment->setDate_checkout(new \DateTime());
            $payment->setDate_pay(null);
        }

        $payment->setTotal_price((float)$price);
        $em->persist($payment);

        $patient->setStatus_pay('unpaid');
        $em->persist($patient);

        $em->flush();
        $this->addFlash('success', 'Price set successfully for patient ID ' . $patientId);
    } catch (\Exception $e) {
        $this->logger->error('Failed to set price for patient ID ' . $patientId . ': ' . $e->getMessage());
        $this->addFlash('error', 'Failed to set price: ' . $e->getMessage());
    }

    return $this->redirectToRoute('app_admin_dashboard_section', ['section' => 'payments']);
}
    #[Route('/admin/uploadphoto', name: 'app_admin_upload_photo', methods: ['POST'])]
    public function uploadPhoto(Request $request, SessionInterface $session, EntityManagerInterface $em): Response
    {
        $adminData = $session->get('admin', []);
        if (!$adminData || !isset($adminData['admin_id'])) {
            $this->logger->warning('No admin data in session, redirecting to login');
            return $this->redirectToRoute('app_admin_login');
        }

        $admin = $em->getRepository(Admin::class)->findOneBy(['admin_id' => $adminData['admin_id']]);
        if (!$admin) {
            $this->logger->error('Admin ID ' . $adminData['admin_id'] . ' not found');
            return $this->redirectToRoute('app_admin_login');
        }

        $file = $request->files->get('photo');
        if (!$file) {
            $this->logger->warning('No file uploaded for admin ID ' . $adminData['admin_id']);
            return $this->render('admin_dashboard/_settings.html.twig', [
                'admin' => $admin,
                'doctors' => [],
                'appointments' => [],
                'patients' => [],
                'error' => 'No file uploaded.',
            ]);
        }

        if (!$file->isValid() || !in_array($file->getMimeType(), ['image/jpeg', 'image/png', 'image/gif'])) {
            $this->logger->warning('Invalid file type uploaded for admin ID ' . $adminData['admin_id']);
            return $this->render('admin_dashboard/_settings.html.twig', [
                'admin' => $admin,
                'doctors' => [],
                'appointments' => [],
                'patients' => [],
                'error' => 'Invalid file type. Only JPEG, PNG, and GIF are allowed.',
            ]);
        }

        try {
            $fileName = md5(uniqid()) . '.' . $file->guessExtension();
            $file->move(
                $this->getParameter('kernel.project_dir') . '/public/uploads/admin_photos',
                $fileName
            );

            $admin->setImage('/uploads/admin_photos/' . $fileName);
            $em->persist($admin);
            $em->flush();

            $session->set('admin', [
                'admin_id' => $admin->getAdmin_id(),
                'username' => $admin->getUsername(),
                'full_name' => $admin->getFull_name(),
                'email' => $admin->getEmail(),
                'image' => $admin->getImage(),
            ]);

            $this->logger->info('Photo uploaded successfully for admin ID ' . $adminData['admin_id']);
        } catch (FileException $e) {
            $this->logger->error('Failed to upload photo for admin ID ' . $adminData['admin_id'] . ': ' . $e->getMessage());
            return $this->render('admin_dashboard/_settings.html.twig', [
                'admin' => $admin,
                'doctors' => [],
                'appointments' => [],
                'patients' => [],
                'error' => 'Failed to upload photo.',
            ]);
        }

        return $this->redirectToRoute('app_admin_dashboard_section', ['section' => 'settings']);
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
#[Route('/doctor/{id}/delete', name: 'app_staff_delete', methods: ['POST'])]
public function deleteStaff(Request $request, Doctor $doctor, EntityManagerInterface $entityManager): Response
    {
        $entityManager->remove($doctor);
        $entityManager->flush();
        
        return $this->redirect($request->headers->get('referer'));
    }

   
    #[Route('/doctor/{id}/edit', name: 'app_staff_edit', methods: ['GET', 'POST'])]
    public function editStaff(Request $request, Doctor $doctor, EntityManagerInterface $entityManager): Response
    {
        if ($request->isMethod('POST')) {
            $doctor->setFull_name($request->request->get('name'));
            $doctor->setGender($request->request->get('gender'));
            $doctor->setMobile_number($request->request->get('mobile_number'));
            $doctor->setSpecialized($request->request->get('description'));
            $doctor->setStatus($request->request->get('status'));
            $doctor->setModify_date(new \DateTime());

            $entityManager->flush();

            return $this->redirect($request->headers->get('referer'));
        }

        return $this->render('admin_dashboard/_staff.html.twig', [
            'doctor' => $doctor,
        ]);
    }

}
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
use App\Entity\Coach;
use App\Entity\Patient;
use App\Entity\Payment;
use App\Entity\Prof;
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
    public function dashboard(SessionInterface $session, EntityManagerInterface $em): Response
    {
        $adminData = $session->get('admin', []);

        if (!$adminData || !isset($adminData['admin_id'])) {
            $this->logger->warning('No admin data in session, redirecting to login');
            return $this->redirectToRoute('app_admin_login');
        }

        $admin = $em->getRepository(Admin::class)->find($adminData['admin_id']);
        if (!$admin) {
            $this->logger->warning('Admin ID ' . $adminData['admin_id'] . ' not found, redirecting to login');
            return $this->redirectToRoute('app_admin_login');
        }

        // Compute chartData for the home section
        $chartData = [];
        $stats = [];

        // Stats for top section
        // In both dashboard() and loadSection('home') methods
$stats['activeStaff'] = [
    'total' => $em->getRepository(Doctor::class)->count(['status' => 'Active']) +
               $em->getRepository(Prof::class)->count(['status' => 'Active']) +
               $em->getRepository(Admin::class)->count() +
               $em->getRepository(Coach::class)->count(['status' => 'Active']),
    'doctors' => $em->getRepository(Doctor::class)->count(['status' => 'Active']),
    'profs' => $em->getRepository(Prof::class)->count(['status' => 'Active']),
    'admins' => $em->getRepository(Admin::class)->count(),
    'coaches' => $em->getRepository(Coach::class)->count(['status' => 'Active']),
];
        $stats['totalPatients'] = $em->getRepository(Patient::class)->count([]);
        $stats['activePatients'] = $em->getRepository(Patient::class)->count(['status' => 'Active']);
        $stats['totalAppointments'] = $em->getRepository(Appointment::class)->count(['date_delete' => null]);

        // Patient chart data (new patients per month over the last 6 months)
        $patientData = [];
        $labels = [];
        $currentDate = new \DateTime();
        for ($i = 5; $i >= 0; $i--) {
            $date = (clone $currentDate)->modify("-$i months");
            $monthStart = $date->modify('first day of this month')->format('Y-m-d');
            $monthEnd = $date->modify('last day of this month')->format('Y-m-d');
            $count = $em->createQueryBuilder()
                ->select('COUNT(p.id)')
                ->from(Patient::class, 'p')
                ->where('p.date >= :start AND p.date <= :end')
                ->setParameter('start', $monthStart)
                ->setParameter('end', $monthEnd)
                ->getQuery()
                ->getSingleScalarResult();
            $patientData[] = $count;
            $labels[] = $date->format('M Y');
        }
        $chartData['patient'] = [
            'labels' => $labels,
            'data' => $patientData,
        ];

        // Payment chart data (total payments per month over the last 6 months)
        $paymentData = [];
        $labels = [];
        $currentDate = new \DateTime();
        for ($i = 5; $i >= 0; $i--) {
            $date = (clone $currentDate)->modify("-$i months");
            $monthStart = $date->modify('first day of this month')->format('Y-m-d');
            $monthEnd = $date->modify('last day of this month')->format('Y-m-d');
            $total = $em->createQueryBuilder()
                ->select('COALESCE(SUM(pay.total_price), 0)')
                ->from(Payment::class, 'pay')
                ->where('pay.date_pay >= :start AND pay.date_pay <= :end')
                ->setParameter('start', $monthStart)
                ->setParameter('end', $monthEnd)
                ->getQuery()
                ->getSingleScalarResult();
            $paymentData[] = $total;
            $labels[] = $date->format('M Y');
        }
        $chartData['payment'] = [
            'labels' => $labels,
            'data' => $paymentData,
        ];

        return $this->render('admin_dashboard/index.html.twig', [
            'admin' => $admin,
            'stats' => $stats,
            'chartData' => $chartData,
        ]);
    }

    #[Route('/admin/adminDashboard/{section}', name: 'app_admin_dashboard_section')]
    public function loadSection(string $section, SessionInterface $session, EntityManagerInterface $em): Response
    {
        $adminData = $session->get('admin', []);
        if (!$adminData || !isset($adminData['admin_id'])) {
            $this->logger->warning('No admin data in session, redirecting to login');
            return $this->redirectToRoute('app_admin_login');
        }

        $fullAdmin = $em->getRepository(Admin::class)->find($adminData['admin_id']);
        if (!$fullAdmin) {
            $this->logger->error('Admin ID ' . $adminData['admin_id'] . ' not found');
            return $this->redirectToRoute('app_admin_login');
        }

        $doctors = [];
        $profs = [];
        $coaches = [];
        $admins = [];
        $appointments = [];
        $patients = [];
        $paymentData = [];
        $stats = [];
        $chartData = [];

        if ($section === 'home') {
            // Stats for top section
            $stats['activeStaff'] = $em->getRepository(Doctor::class)->count(['status' => 'Active']) +
                                    $em->getRepository(Prof::class)->count(['status' => 'Active']) +
                                $em->getRepository(Admin::class)->count() +
                                    $em->getRepository(Coach::class)->count(['status' => 'Active']);
            $stats['totalPatients'] = $em->getRepository(Patient::class)->count([]);
            $stats['activePatients'] = $em->getRepository(Patient::class)->count(['status' => 'Active']);
            $stats['totalAppointments'] = $em->getRepository(Appointment::class)->count(['date_delete' => null]);

            // Patient chart data (new patients per month over the last 6 months)
            $patientData = [];
            $labels = [];
            $currentDate = new \DateTime();
            for ($i = 5; $i >= 0; $i--) {
                $date = (clone $currentDate)->modify("-$i months");
                $monthStart = $date->modify('first day of this month')->format('Y-m-d');
                $monthEnd = $date->modify('last day of this month')->format('Y-m-d');
                $count = $em->createQueryBuilder()
                    ->select('COUNT(p.id)')
                    ->from(Patient::class, 'p')
                    ->where('p.date >= :start AND p.date <= :end')
                    ->setParameter('start', $monthStart)
                    ->setParameter('end', $monthEnd)
                    ->getQuery()
                    ->getSingleScalarResult();
                $patientData[] = $count;
                $labels[] = $date->format('M Y');
            }
            $chartData['patient'] = [
                'labels' => $labels,
                'data' => $patientData,
            ];

            // Payment chart data (total payments per month over the last 6 months)
            $paymentData = [];
            $labels = [];
            $currentDate = new \DateTime();
            for ($i = 5; $i >= 0; $i--) {
                $date = (clone $currentDate)->modify("-$i months");
                $monthStart = $date->modify('first day of this month')->format('Y-m-d');
                $monthEnd = $date->modify('last day of this month')->format('Y-m-d');
                $total = $em->createQueryBuilder()
                    ->select('COALESCE(SUM(pay.total_price), 0)')
                    ->from(Payment::class, 'pay')
                    ->where('pay.date_pay >= :start AND pay.date_pay <= :end')
                    ->setParameter('start', $monthStart)
                    ->setParameter('end', $monthEnd)
                    ->getQuery()
                    ->getSingleScalarResult();
                $paymentData[] = $total;
                $labels[] = $date->format('M Y');
            }
            $chartData['payment'] = [
                'labels' => $labels,
                'data' => $paymentData,
            ];
        } elseif ($section === 'staff') {
            $doctors = $em->getRepository(Doctor::class)->findAll();
            $profs = $em->getRepository(Prof::class)->findAll();
            $coaches = $em->getRepository(Coach::class)->findAll();
            $admins = $em->getRepository(Admin::class)->findAll();
        } elseif ($section === 'appointments') {
            $appointments = $em->getRepository(Appointment::class)->findBy(['date_delete' => null]);
        } elseif ($section === 'patients') {
            $patients = $em->getRepository(Patient::class)->findAll();
            $doctors = $em->getRepository(Doctor::class)->findAll();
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
            'admin' => $fullAdmin,
            'doctors' => $doctors,
            'profs' => $profs,
            'coaches' => $coaches,
            'admins' => $admins,
            'appointments' => $appointments,
            'patients' => $patients,
            'paymentData' => $paymentData,
            'stats' => $stats,
            'chartData' => $chartData,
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

    #[Route('/prof/{id}/delete', name: 'app_prof_delete', methods: ['POST'])]
    public function deleteProf(Request $request, Prof $prof, EntityManagerInterface $entityManager): Response
    {
        if ($this->isCsrfTokenValid('delete' . $prof->getId(), $request->request->get('_token'))) {
            $entityManager->remove($prof);
            $entityManager->flush();
            $this->logger->info('Professor ID ' . $prof->getId() . ' deleted');
        }
        return $this->redirect($request->headers->get('referer'));
    }

  

    #[Route('/coach/{id}/delete', name: 'app_coach_delete', methods: ['POST'])]
    public function deleteCoach(Request $request, Coach $coach, EntityManagerInterface $entityManager): Response
    {
        if ($this->isCsrfTokenValid('delete' . $coach->getId(), $request->request->get('_token'))) {
            $entityManager->remove($coach);
            $entityManager->flush();
            $this->logger->info('Coach ID ' . $coach->getId() . ' deleted');
        }
        return $this->redirect($request->headers->get('referer'));
    }

   #[Route('/prof/{id}/edit', name: 'app_prof_edit', methods: ['GET', 'POST'])]
public function editProf(Request $request, Prof $prof, EntityManagerInterface $entityManager): Response
{
    if ($request->isMethod('POST')) {
        $prof->setFull_name($request->request->get('name'));
        $prof->setGender($request->request->get('gender'));
        $prof->setMobile_number($request->request->get('mobile_number'));
        $prof->setStatus($request->request->get('status'));
        $prof->setModify_date(new \DateTime());

        $entityManager->flush();
        $this->logger->info('Professor ID ' . $prof->getId() . ' updated');

        return $this->redirect($request->headers->get('referer'));
    }

    return $this->render('admin_dashboard/_staff.html.twig', [
        'prof' => $prof,
    ]);
}

    #[Route('/coach/{id}/edit', name: 'app_coach_edit', methods: ['GET', 'POST'])]
    public function editCoach(Request $request, Coach $coach, EntityManagerInterface $entityManager): Response
    {
        if ($request->isMethod('POST')) {
            $coach->setFull_name($request->request->get('name'));
            $coach->setGender($request->request->get('gender'));
            $coach->setMobile_number($request->request->get('mobile_number'));
            $coach->setAddress($request->request->get('address'));
            $coach->setStatus($request->request->get('status'));
            $coach->setModify_date(new \DateTime());

            $entityManager->flush();
            $this->logger->info('Coach ID ' . $coach->getId() . ' updated');

            return $this->redirect($request->headers->get('referer'));
        }

        return $this->render('admin_dashboard/_staff.html.twig', [
            'coach' => $coach,
        ]);
    }
    
    #[Route('/admin/{id}/delete', name: 'app_admin_delete', methods: ['POST'])]
    public function deleteAdmin(Request $request, Admin $admin, EntityManagerInterface $entityManager, SessionInterface $session): Response
    {
        if ($this->isCsrfTokenValid('delete' . $admin->getAdmin_id(), $request->request->get('_token'))) {
            // Prevent deleting the currently logged-in admin
            $adminData = $session->get('admin', []);
            if ($adminData && isset($adminData['admin_id']) && $admin->getAdmin_id() === $adminData['admin_id']) {
                $this->logger->warning('Attempted to delete currently logged-in admin ID ' . $admin->getAdmin_id());
                $this->addFlash('error', 'You cannot delete your own admin account.');
                return $this->redirect($request->headers->get('referer'));
            }

            $entityManager->remove($admin);
            $entityManager->flush();
            $this->logger->info('Admin ID ' . $admin->getAdmin_id() . ' deleted');
        }
        return $this->redirect($request->headers->get('referer'));
    }

    #[Route('/admin/{id}/edit', name: 'app_admin_edit', methods: ['GET', 'POST'])]
    public function editAdmin(Request $request, Admin $admin, EntityManagerInterface $entityManager): Response
    {
        if ($request->isMethod('POST')) {
            $admin->setFull_name($request->request->get('name'));
            $admin->setGender($request->request->get('gender'));
            $admin->setEmail($request->request->get('email'));
            $admin->setUsername($request->request->get('username'));
            $admin->setDate(new \DateTime());

            $entityManager->flush();
            $this->logger->info('Admin ID ' . $admin->getAdmin_id() . ' updated');

            return $this->redirect($request->headers->get('referer'));
        }

        return $this->render('admin_dashboard/_staff.html.twig', [
            'admin' => $admin,
        ]);
    }

   #[Route('/patient/{id}/edit', name: 'app_patient_edit', methods: ['GET', 'POST'])]
    public function editPatient(Request $request, Patient $patient, EntityManagerInterface $entityManager): Response
    {
        if ($request->isMethod('POST')) {
            $patient->setPatient_id($request->request->get('patient_id'));
            $patient->setFull_name($request->request->get('full_name'));
            $patient->setEmail($request->request->get('email'));
            $patient->setGender($request->request->get('gender'));
            $patient->setMobile_number($request->request->get('mobile_number'));
            $patient->setAddress($request->request->get('address'));
            $patient->setDate_modify(new \DateTime());
            $patient->setStatus($request->request->get('status'));
            $patient->setDoctor($request->request->get('doctor')); // Set the doctor field
            $entityManager->flush();
            $this->logger->info('Patient ID ' . $patient->getId() . ' updated');

            return $this->redirect($request->headers->get('referer'));
        }

        return $this->render('patient/_patient.html.twig', [
            'patient' => $patient,
        ]);
    }
   #[Route('/patient/{id}/delete', name: 'app_patient_delete', methods: ['POST'])]
    public function deletePatient(Request $request, Patient $patient, EntityManagerInterface $entityManager, SessionInterface $session): Response
    {
        if ($this->isCsrfTokenValid('delete' . $patient->getId(), $request->request->get('_token'))) {
            $entityManager->remove($patient);
            $entityManager->flush();
            $this->logger->info('Patient ID ' . $patient->getId() . ' deleted');
        } else {
            $this->addFlash('error', 'Invalid CSRF token.');
        }

        return $this->redirect($request->headers->get('referer'));
    }


   #[Route('/admin/add', name: 'app_admin_add', methods: ['POST'])]
    public function addAdmin(Request $request, EntityManagerInterface $entityManager, SessionInterface $session): Response
    {
        if ($this->isCsrfTokenValid('add_admin', $request->request->get('_token'))) {
            $admin = new Admin();
            $admin->setEmail($request->request->get('email'));
            $admin->setUsername($request->request->get('username'));
            $admin->setPassword($request->request->get('password')); // Consider hashing the password
            $admin->setFull_name($request->request->get('full_name'));
            $admin->setGender($request->request->get('gender'));
            $admin->setDate(new \DateTime());

            $entityManager->persist($admin);
            $entityManager->flush();
            $this->logger->info('Admin ID ' . $admin->getAdmin_id() . ' created');

            return $this->redirect($request->headers->get('referer'));
        }

        $this->addFlash('error', 'Invalid CSRF token.');
        return $this->redirect($request->headers->get('referer'));
    }
 #[Route('/doctor/add', name: 'app_doctor_add', methods: ['POST'])]
    public function addDoctor(Request $request, EntityManagerInterface $entityManager, SessionInterface $session): Response
    {
        if ($this->isCsrfTokenValid('add_doctor', $request->request->get('_token'))) {
            $doctor = new Doctor();
            $doctor->setFull_name($request->request->get('full_name'));
            $doctor->setGender($request->request->get('gender'));
            $doctor->setMobile_number($request->request->get('mobile_number'));
            $doctor->setEmail($request->request->get('email'));
            $doctor->setSpecialized($request->request->get('specialized'));
            $doctor->setPassword($request->request->get('password')); // Consider hashing the password
            $doctor->setStatus($request->request->get('status'));
            $doctor->setDoctor_id('DID-' . str_pad(mt_rand(1, 50), 5, '0', STR_PAD_LEFT)); // Generate unique doctor_id
            $doctor->setDate(new \DateTime());
            $doctor->setModify_date(new \DateTime());
            $doctor->setAddress($request->request->get('address'));
            $doctor->setImage(null);

            $entityManager->persist($doctor);
            $entityManager->flush();
            $this->logger->info('Doctor ID ' . $doctor->getId() . ' created');

            return $this->redirect($request->headers->get('referer'));
        }

        $this->addFlash('error', 'Invalid CSRF token.');
        return $this->redirect($request->headers->get('referer'));
    }

  #[Route('/coach/add', name: 'app_coach_add', methods: ['POST'])]
    public function addCoach(Request $request, EntityManagerInterface $entityManager, SessionInterface $session): Response
    {
        if ($this->isCsrfTokenValid('add_coach', $request->request->get('_token'))) {
            $coach = new Coach();
            $coach->setFull_name($request->request->get('full_name'));
            $coach->setGender($request->request->get('gender'));
            $coach->setMobile_number($request->request->get('mobile_number'));
            $coach->setEmail($request->request->get('email'));
            $coach->setPassword($request->request->get('password')); // Consider hashing the password
            $coach->setAddress($request->request->get('address'));
            $coach->setStatus($request->request->get('status'));
            $coach->setCoach_id('COACH000' . str_pad(mt_rand(1, 50), 5, '0', STR_PAD_LEFT)); // Generate unique coach_id
            $coach->setDate(new \DateTime());
            $coach->setModify_date(new \DateTime());
            $coach->setImage(null);

            $entityManager->persist($coach);
            $entityManager->flush();
            $this->logger->info('Coach ID ' . $coach->getId() . ' created');

            return $this->redirect($request->headers->get('referer'));
        }

        $this->addFlash('error', 'Invalid CSRF token.');
        return $this->redirect($request->headers->get('referer'));
    }
 #[Route('/prof/add', name: 'app_prof_add', methods: ['POST'])]
    public function addProf(Request $request, EntityManagerInterface $entityManager, SessionInterface $session): Response
    {
        if ($this->isCsrfTokenValid('add_prof', $request->request->get('_token'))) {
            $prof = new Prof();
            $prof->setFull_name($request->request->get('full_name'));
            $prof->setGender($request->request->get('gender'));
            $prof->setMobile_number($request->request->get('mobile_number'));
            $prof->setEmail($request->request->get('email'));
            $prof->setUsername($request->request->get('username'));
            $prof->setPassword($request->request->get('password')); // Consider hashing the password
            $prof->setStatus($request->request->get('status'));
            $prof->setProf_id(  str_pad(mt_rand(1, 99999), 5, '0', STR_PAD_LEFT)); // Generate unique prof_id
            $prof->setDate(new \DateTime());
            $prof->setImage(null);

            $entityManager->persist($prof);
            $entityManager->flush();
            $this->logger->info('Professor ID ' . $prof->getId() . ' created');

            return $this->redirect($request->headers->get('referer'));
        }

        $this->addFlash('error', 'Invalid CSRF token.');
        return $this->redirect($request->headers->get('referer'));
    }

      #[Route('/patient/add', name: 'app_patient_add', methods: ['POST'])]
    public function addPatient(Request $request, EntityManagerInterface $entityManager, SessionInterface $session): Response
    {
        if ($this->isCsrfTokenValid('add_patient', $request->request->get('_token'))) {
            $patient = new Patient();
            $patient->setFull_name($request->request->get('full_name'));
            $patient->setGender($request->request->get('gender'));
            $patient->setEmail($request->request->get('email'));
            $patient->setMobile_number($request->request->get('mobile_number'));
            $patient->setAddress($request->request->get('address'));
            $patient->setPassword($request->request->get('password')); // Password added
            $patient->setDate(new \DateTime());
            $patient->setDate_modify(new \DateTime());
            $patient->setStatus($request->request->get('status'));
            $patient->setPatient_id( str_pad(mt_rand(1, 99), 5, '0', STR_PAD_LEFT)); // Generate unique patient_id
            $patient->setImage(null);
            $patient->setDescription(null);
            $patient->setDiagnosis(null);
            $patient->setTreatment(null);
            $patient->setDoctor(null);
            $patient->setSpecialized(null);
            $patient->setFirst_time(null);
            $patient->setStatus_pay(null);
            $patient->setPrice(null);

            $entityManager->persist($patient);
            $entityManager->flush();
            $this->logger->info('Patient ID ' . $patient->getId() . ' created');

            return $this->redirect($request->headers->get('referer'));
        }

        return $this->redirect($request->headers->get('referer'));
    }
}
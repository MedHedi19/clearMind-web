<?php

namespace App\Controller;

use App\Entity\Doctor;
use App\Entity\Patient;
use App\Entity\Appointment;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\HttpFoundation\Session\SessionInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

final class PatientDashboardController extends AbstractController
{
    private $logger;

    public function __construct(LoggerInterface $logger)
    {
        $this->logger = $logger;
    }

    #[Route('/patient/patientDashboard', name: 'app_patient_dashboard')]
    public function dashboard(SessionInterface $session): Response
    {
        $patient = $session->get('patient', []);

        if (!$patient) {
            $this->logger->warning('No patient data in session, redirecting to login');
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
            $this->logger->warning('No patient data in session, redirecting to login');
            return $this->redirectToRoute('app_patient_login');
        }

        // Fetch all active doctors for both "staff" and "appointments" sections
        $doctors = [];
        if ($section === 'staff' || $section === 'appointments') {
            $doctors = $em->getRepository(Doctor::class)->findBy(['delete_date' => null]);
            $this->logger->info('Fetched ' . count($doctors) . ' doctors for ' . $section . ' section');
        }

        // Fetch patient records for the "home" section
        $patientRecords = [];
        if ($section === 'home') {
            $patientRecords = $em->getRepository(Patient::class)->findBy([
                'patient_id' => $patient['patient_id'] ?? null,
                'date_delete' => null,
            ]);
            $this->logger->info('Fetched ' . count($patientRecords) . ' patient records for home section');
        }

        $fullPatient = null;
        if ($section === 'settings' || $section === 'appointments') {
            $patientId = $patient['id'];
            $fullPatient = $em->getRepository(Patient::class)->find($patientId);
            if (!$fullPatient) {
                $this->logger->error('Patient ID ' . $patientId . ' not found for ' . $section . ' section');
            }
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
            'full_patient' => $fullPatient,
            'doctors' => $doctors
        ]);
    }

    #[Route('/patient/update-profile', name: 'app_patient_update_profile', methods: ['POST'])]
    public function updateProfile(Request $request, SessionInterface $session, EntityManagerInterface $em): Response
    {
        $patientData = $session->get('patient', []);
        if (!$patientData) {
            $this->logger->warning('No patient data in session, redirecting to login');
            return $this->redirectToRoute('app_patient_login');
        }
        $patientId = $patientData['id'];

        $patient = $em->getRepository(Patient::class)->find($patientId);
        if (!$patient) {
            $this->logger->error('Patient ID ' . $patientId . ' not found');
            return $this->redirectToRoute('app_patient_login');
        }

        $fullName = $request->request->get('full_name');
        $mobileNumber = $request->request->get('mobile_number');
        $gender = $request->request->get('gender');
        $password = $request->request->get('password');
        $address = $request->request->get('address');

        if ($fullName !== null) {
            $patient->setFull_name($fullName);
        }
        if ($mobileNumber !== null) {
            $patient->setMobile_number($mobileNumber);
        }
        if ($gender !== null) {
            $patient->setGender($gender);
        }
        if ($password !== null && $password !== '') {
            $patient->setPassword($password);
            $this->logger->info('Password updated for patient ID ' . $patientId);
        }
        if ($address !== null) {
            $patient->setAddress($address);
        }

        try {
            $em->persist($patient);
            $em->flush();
            $this->logger->info('Profile updated for patient ID ' . $patientId);
        } catch (\Exception $e) {
            $this->logger->error('Failed to update profile for patient ID ' . $patientId . ': ' . $e->getMessage());
            throw $e;
        }

        $session->set('patient', [
            'id' => $patient->getId(),
            'full_name' => $patient->getFull_name(),
            'patient_id' => $patient->getPatient_id(),
        ]);

        return $this->redirectToRoute('app_patient_dashboard_section', ['section' => 'settings']);
    }
    #[Route('/patient/book-appointment', name: 'app_book_appointment', methods: ['POST'])]
    public function bookAppointment(Request $request, EntityManagerInterface $em, SessionInterface $session): Response
    {
        $patient = $session->get('patient', []);
        if (!$patient) {
            $this->logger->warning('No patient data in session, redirecting to login');
            return $this->redirectToRoute('app_patient_login');
        }

        $patientEntity = $em->getRepository(Patient::class)->find($request->request->get('patient_id'));
        $doctorEntity = $em->getRepository(Doctor::class)->find($request->request->get('doctor_id'));

        if (!$patientEntity || !$doctorEntity) {
            $this->logger->error('Patient or Doctor not found');
            $this->addFlash('error', 'Patient or Doctor not found.');
            return $this->redirectToRoute('app_patient_dashboard_section', ['section' => 'appointments']);
        }

        $description = $request->request->get('description');
        $schedule = $request->request->get('schedule');

        if (!$description || !$schedule || !$request->request->get('doctor_id')) {
            $this->logger->warning('Missing required form fields');
            $this->addFlash('error', 'Please fill in all required fields.');
            return $this->redirectToRoute('app_patient_dashboard_section', ['section' => 'appointments']);
        }

        try {
            $appointment = new Appointment();
            $appointment->setId(random_int(1, 1000000)); // Consider auto-increment or UUID in production
            $appointment->setAppointment_id(random_int(1, 1000000)); // Unique appointment ID
            $appointment->setPatient_id($patientEntity->getPatient_id());
            $appointment->setName($patientEntity->getFull_name());
            $appointment->setGender($patientEntity->getGender());
            $appointment->setDescription($description);
            $appointment->setDiagnosis(''); // Initially empty
            $appointment->setTreatment(''); // Initially empty
            $appointment->setMobile_number($patientEntity->getMobile_number());
            $appointment->setAddress($patientEntity->getAddress());
            $appointment->setDate(new \DateTime());
            $appointment->setDate_modify(new \DateTime());
            $appointment->setDate_delete(null); // No deletion date
            $appointment->setStatus('Pending'); // Default status
            $appointment->setDoctor($doctorEntity->getFull_name());
            $appointment->setSpecialized($doctorEntity->getSpecialized());
            $appointment->setSchedule(new \DateTime($schedule));

            $em->persist($appointment);
            $em->flush();

            $this->logger->info('Appointment booked for patient ID ' . $patientEntity->getPatient_id());
            $this->addFlash('success', 'Appointment booked successfully!');
        } catch (\Exception $e) {
            $this->logger->error('Failed to book appointment: ' . $e->getMessage());
            $this->addFlash('error', 'Failed to book appointment. Please try again.');
        }

        return $this->redirectToRoute('app_patient_dashboard_section', ['section' => 'appointments']);
    }
}
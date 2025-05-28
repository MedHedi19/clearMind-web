<?php

namespace App\Controller;

use App\Entity\Appointment;
use App\Entity\Doctor;
use App\Entity\Patient;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request; // Correct import
use Symfony\Component\HttpFoundation\File\Exception\FileException;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\Session\SessionInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\HttpFoundation\JsonResponse;
final class DoctorDashboardController extends AbstractController
{
    private LoggerInterface $logger;
    private EntityManagerInterface $entityManager;

    public function __construct(LoggerInterface $logger, EntityManagerInterface $entityManager)
    {
        $this->logger = $logger;
        $this->entityManager = $entityManager;
    }

    #[Route('/doctor/doctorDashboard', name: 'app_doctor_dashboard')]
    public function dashboard(SessionInterface $session, EntityManagerInterface $em): Response
    {
        $doctorData = $session->get('doctor', []);
        if (!$doctorData || !isset($doctorData['doctor_id'])) {
            $this->logger->warning('No doctor data or doctor_id in session, redirecting to login');
            return $this->redirectToRoute('app_doctor_login');
        }

        $doctorId = $doctorData['doctor_id'];
        $this->logger->info("Fetching Doctor with doctor_id: $doctorId");
        $doctor = $em->getRepository(Doctor::class)->findOneBy(['doctor_id' => $doctorId]);
        if (!$doctor) {
            $this->logger->error("Doctor with doctor_id $doctorId not found in database");
            return $this->redirectToRoute('app_doctor_login');
        }

        // Update session with doctor data
        $session->set('doctor', [
            'doctor_id' => $doctor->getDoctor_id(),
            'full_name' => $doctor->getFull_name(),
            'email' => $doctor->getEmail(),
            'mobile_number' => $doctor->getMobile_number(),
            'image' => $doctor->getImage(),
        ]);

        return $this->render('doctor_dashboard/index.html.twig', [
            'doctor' => [
                'doctor_id' => $doctor->getDoctor_id(),
                'full_name' => $doctor->getFull_name(),
                'email' => $doctor->getEmail(),
                'mobile_number' => $doctor->getMobile_number(),
                'gender' => $doctor->getGender(),
                'specialized' => $doctor->getSpecialized(),
                'address' => $doctor->getAddress(),
                'image' => $doctor->getImage() ?: 'https://via.placeholder.com/150x150.png?text=Doctor',
                'date' => $doctor->getDate(),
            ],
        ]);
    }

  #[Route('/doctor/doctorDashboard/{section}', name: 'app_doctor_dashboard_section')]
public function loadSection(
    string $section,
    SessionInterface $session,
    EntityManagerInterface $em,
    LoggerInterface $logger
): Response {
    $doctorData = $session->get('doctor', []);
    if (!$doctorData || !isset($doctorData['doctor_id'])) {
        $logger->warning('No doctor data or doctor_id in session, redirecting to login');
        return $this->redirectToRoute('app_doctor_login');
    }

    $doctorId = $doctorData['doctor_id'];
    $logger->info("Fetching Doctor with doctor_id: $doctorId");
    $fullDoctor = $em->getRepository(Doctor::class)->findOneBy(['doctor_id' => $doctorId]);
    if (!$fullDoctor) {
        $logger->error("Doctor with doctor_id $doctorId not found in database");
        return $this->redirectToRoute('app_doctor_login');
    }
    $logger->info("Doctor full_name: " . ($fullDoctor->getFull_name() ?? 'Not set'));

    // Initialize $data early
    $data = [
        'doctor' => [
            'doctor_id' => $fullDoctor->getDoctor_id(),
            'full_name' => $fullDoctor->getFull_name(),
            'email' => $fullDoctor->getEmail(),
            'mobile_number' => $fullDoctor->getMobile_number(),
            'gender' => $fullDoctor->getGender(),
            'specialized' => $fullDoctor->getSpecialized(),
            'address' => $fullDoctor->getAddress(),
            'image' => $fullDoctor->getImage() ?: 'https://via.placeholder.com/150x150.png?text=Doctor',
            'date' => $fullDoctor->getDate(),
        ],
        'error' => null,
    ];

    $stats = [];
    $chartData = [];
    $patients = [];

    if ($section === 'home') {
        // Stats for top section
        $stats['totalDoctors'] = $em->getRepository(Doctor::class)->count([]);
        $stats['totalPatients'] = $em->getRepository(Patient::class)->count([]);
        $stats['activePatients'] = $em->getRepository(Patient::class)->count(['status' => 'Active']);
        $stats['totalAppointments'] = $em->getRepository(Appointment::class)->count(['date_delete' => null]);

        // Patient chart data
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

        $data['stats'] = $stats;
        $data['chartData'] = $chartData;
    } elseif ($section === 'appointments') {
        $appointments = $em->createQueryBuilder()
            ->select('a')
            ->from(Appointment::class, 'a')
            ->andWhere('a.date_delete IS NULL')
            ->orderBy('a.schedule', 'ASC')
            ->getQuery()
            ->getResult();

        $logger->info("Appointments found: " . count($appointments));

        if (empty($appointments)) {
            $sampleAppointments = $em->getRepository(Appointment::class)->findBy(
                ['date_delete' => null],
                ['schedule' => 'ASC'],
                5
            );
            $doctorValues = array_map(fn($appt) => $appt->getDoctor(), $sampleAppointments);
            $logger->info("Sample doctor values in Appointment table: " . implode(', ', $doctorValues));
        }

        $data['appointments'] = $appointments;
    } elseif ($section === 'patients') {
        $patients = $em->createQueryBuilder()
            ->select('p')
            ->from(Patient::class, 'p')
            ->orderBy('p.full_name', 'ASC')
            ->getQuery()
            ->getResult();

        $logger->info("Patients found: " . count($patients));

        if (empty($patients)) {
            $logger->info("No patients found in the database");
        }

        $data['patients'] = $patients;
    }

    $template = match ($section) {
        'home' => 'doctor_dashboard/_home.html.twig',
        'appointments' => 'doctor_dashboard/_appointments.html.twig',
        'patients' => 'doctor_dashboard/_patients.html.twig',
        'settings' => 'doctor_dashboard/_settings.html.twig',
        default => throw $this->createNotFoundException('Section not found'),
    };

    return $this->render($template, $data);
}


      #[Route('/doctor/patient/{id}/update-info', name: 'app_doctor_patient_update_info', methods: ['POST'])]
    public function updatePatientInfo(Request $request, Patient $patient, EntityManagerInterface $entityManager): Response
    {
        if ($request->isMethod('POST')) {
            $patient->setFull_name($request->request->get('fullName'));
            $patient->setDescription($request->request->get('description'));
            $patient->setDiagnosis($request->request->get('diagnosis'));
            $patient->setTreatment($request->request->get('treatment'));
            $patient->setDate_modify(new \DateTime());
            $entityManager->flush();
            $this->logger->info('Patient ID ' . $patient->getId() . ' info updated');

            return $this->redirect($request->headers->get('referer'));
        }

        return $this->redirect($request->headers->get('referer'));
    }

    
    #[Route('/doctor/update-profile', name: 'app_doctor_update_profile', methods: ['POST'])]
    public function updateProfile(Request $request, SessionInterface $session, EntityManagerInterface $em): Response
    {
        $doctorData = $session->get('doctor', []);
        if (!$doctorData || !isset($doctorData['doctor_id'])) {
            $this->logger->warning('No doctor data in session, redirecting to login');
            return $this->redirectToRoute('app_doctor_login');
        }

        $doctorId = $doctorData['doctor_id'];
        $doctor = $em->getRepository(Doctor::class)->findOneBy(['doctor_id' => $doctorId]);
        if (!$doctor) {
            $this->logger->error("Doctor ID $doctorId not found");
            return $this->redirectToRoute('app_doctor_login');
        }

        $fullName = $request->request->get('full_name');
        $email = $request->request->get('email');
        $mobileNumber = $request->request->get('mobile_number');
        $gender = $request->request->get('gender');
        $specialized = $request->request->get('specialized');
        $address = $request->request->get('address');
        $password = $request->request->get('password');

        if ($fullName !== null) {
            $doctor->setFull_name($fullName);
        }
        if ($email !== null) {
            $doctor->setEmail($email);
        }
        if ($mobileNumber !== null) {
            $doctor->setMobile_number($mobileNumber);
        }
        if ($gender !== null) {
            $doctor->setGender($gender);
        }
        if ($specialized !== null) {
            $doctor->setSpecialized($specialized);
        }
        if ($address !== null) {
            $doctor->setAddress($address);
        }
        if ($password !== null && $password !== '') {
            $doctor->setPassword($password);
            $this->logger->info("Password updated for doctor ID $doctorId");
        }

        try {
            $doctor->setModify_date(new \DateTime());
            $em->persist($doctor);
            $em->flush();
            $this->logger->info("Profile updated for doctor ID $doctorId");
        } catch (\Exception $e) {
            $this->logger->error("Failed to update profile for doctor ID $doctorId: " . $e->getMessage());
            return $this->render('doctor_dashboard/_settings.html.twig', [
                'doctor' => $doctorData,
                'error' => 'Failed to update profile. Please try again.',
            ]);
        }

        $session->set('doctor', [
            'doctor_id' => $doctor->getDoctor_id(),
            'full_name' => $doctor->getFull_name(),
            'email' => $doctor->getEmail(),
            'mobile_number' => $doctor->getMobile_number(),
            'image' => $doctor->getImage(),
        ]);

        return $this->redirectToRoute('app_doctor_dashboard_section', ['section' => 'settings']);
    }

    #[Route('/doctor/uploadphoto', name: 'app_doctor_upload_photo', methods: ['POST'])]
    public function uploadPhoto(Request $request, SessionInterface $session, EntityManagerInterface $em): Response
    {
        $doctorData = $session->get('doctor', []);
        if (!$doctorData || !isset($doctorData['doctor_id'])) {
            $this->logger->warning('No doctor data in session, redirecting to login');
            return $this->redirectToRoute('app_doctor_login');
        }

        $doctor = $em->getRepository(Doctor::class)->findOneBy(['doctor_id' => $doctorData['doctor_id']]);
        if (!$doctor) {
            $this->logger->error('Doctor ID ' . $doctorData['doctor_id'] . ' not found');
            return $this->redirectToRoute('app_doctor_login');
        }

        $file = $request->files->get('photo');
        if (!$file) {
            $this->logger->warning('No file uploaded for doctor ID ' . $doctorData['doctor_id']);
            return $this->render('doctor_dashboard/_settings.html.twig', [
                'doctor' => $doctorData,
                'error' => 'No file uploaded.',
            ]);
        }

        if (!$file->isValid() || !in_array($file->getMimeType(), ['image/jpeg', 'image/png', 'image/gif'])) {
            $this->logger->warning('Invalid file type uploaded for doctor ID ' . $doctorData['doctor_id']);
            return $this->render('doctor_dashboard/_settings.html.twig', [
                'doctor' => $doctorData,
                'error' => 'Invalid file type. Only JPEG, PNG, and GIF are allowed.',
            ]);
        }

        try {
            $fileName = md5(uniqid()) . '.' . $file->guessExtension();
            $file->move(
                $this->getParameter('kernel.project_dir') . '/public/uploads/doctor_photos',
                $fileName
            );

            $doctor->setImage('/uploads/doctor_photos/' . $fileName);
            $doctor->setModify_date(new \DateTime());
            $em->persist($doctor);
            $em->flush();

            $session->set('doctor', [
                'doctor_id' => $doctor->getDoctor_id(),
                'full_name' => $doctor->getFull_name(),
                'email' => $doctor->getEmail(),
                'mobile_number' => $doctor->getMobile_number(),
                'image' => $doctor->getImage(),
            ]);

            $this->logger->info('Photo uploaded successfully for doctor ID ' . $doctorData['doctor_id']);
        } catch (FileException $e) {
            $this->logger->error('Failed to upload photo for doctor ID ' . $doctorData['doctor_id'] . ': ' . $e->getMessage());
            return $this->render('doctor_dashboard/_settings.html.twig', [
                'doctor' => $doctorData,
                'error' => 'Failed to upload photo.',
            ]);
        }

        return $this->redirectToRoute('app_doctor_dashboard_section', ['section' => 'settings']);
    }
    #[Route('/doctor/patient/{id}/book', name: 'app_doctor_patient_book', methods: ['POST'])]
    public function bookAppointment(Request $request, Patient $patient, EntityManagerInterface $entityManager): Response
    {
        if ($request->isMethod('POST')) {
            $appointment = new Appointment();
            $appointment->setPatient_id($request->request->get('patient_id'));
            $appointment->setName($request->request->get('name'));
            $appointment->setGender($request->request->get('gender'));
            $appointment->setMobile_number($request->request->get('mobile_number'));
            $appointment->setAddress($request->request->get('address'));
            $appointment->setDescription($request->request->get('description', ''));
            $appointment->setDiagnosis($request->request->get('diagnosis'));
            $appointment->setTreatment($request->request->get('treatment'));
            $appointment->setDoctor($request->request->get('doctor'));
            $appointment->setSpecialized($request->request->get('specialized'));
            $appointment->setSchedule(new \DateTime($request->request->get('schedule')));
            $appointment->setStatus($request->request->get('status'));
            $appointment->setDate(new \DateTime());
            $appointment->setDate_modify(new \DateTime());

            // Generate a random appointment_id between 10 and 100
            $maxAttempts = 10;
            $attempt = 0;
            $appointmentRepository = $entityManager->getRepository(Appointment::class);

            do {
                $randomId = random_int(10, 100);
                $existingAppointment = $appointmentRepository->findOneBy(['appointment_id' => $randomId]);
                $attempt++;

                if (!$existingAppointment) {
                    $appointment->setAppointment_id($randomId);
                    break;
                }

                if ($attempt >= $maxAttempts) {
                    throw new \Exception('Unable to generate a unique appointment ID after ' . $maxAttempts . ' attempts.');
                }
            } while (true);

            $entityManager->persist($appointment);
            $entityManager->flush();
            $this->logger->info('Appointment ID ' . $appointment->getId() . ' created for Patient ID ' . $patient->getId());

            return $this->redirect($request->headers->get('referer'));
        }

        return $this->redirect($request->headers->get('referer'));
    }
}
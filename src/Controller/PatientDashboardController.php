<?php

namespace App\Controller;

use App\Entity\Doctor;
use App\Entity\Patient;
use App\Entity\Appointment;
use App\Entity\Coach;
use App\Entity\Cours;
use App\Entity\Homework;
use App\Entity\Message;
use App\Entity\Payment;
use App\Entity\Post;
use App\Entity\Prof;
use App\Entity\Review;
use App\Entity\Task;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;
use Stripe\Stripe;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\HttpFoundation\Session\SessionInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Stripe\Checkout\Session;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\HttpFoundation\File\Exception\FileException;
use Symfony\Contracts\HttpClient\HttpClientInterface;

final class PatientDashboardController extends AbstractController
{
      private $logger;
    private $httpClient;

    public function __construct(LoggerInterface $logger, HttpClientInterface $httpClient)
    {
        $this->logger = $logger;
        $this->httpClient = $httpClient;
    }

    #[Route('/patient/patientDashboard', name: 'app_patient_dashboard')]
     public function dashboard(SessionInterface $session, EntityManagerInterface $em): Response
    {
        $patientData = $session->get('patient', []);
        if (!$patientData || !isset($patientData['patient_id'])) {
            $this->logger->warning('No patient data in session, redirecting to login');
            return $this->redirectToRoute('app_patient_login');
        }

        $patient = $em->getRepository(Patient::class)->findOneBy(['patient_id' => $patientData['patient_id']]);
        if (!$patient) {
            $this->logger->warning('Patient ID ' . $patientData['patient_id'] . ' not found');
            return $this->redirectToRoute('app_patient_login');
        }

        return $this->render('patient_dashboard/index.html.twig', [
            'patient' => [
                'id' => $patient->getId(),
                'patient_id' => $patient->getPatient_id(),
                'full_name' => $patient->getFull_name(),
                'mobile_number' => $patient->getMobile_number(),
                'gender' => $patient->getGender(),
                'address' => $patient->getAddress(),
                'image' => $patient->getImage() ?: 'https://placehold.co/40x40?text=PDP',
                'date' => $patient->getDate() ? $patient->getDate()->format('Y-m-d') : null,
            ],
        ]);
    }


     #[Route('/patient/patientDashboard/{section}', name: 'app_patient_dashboard_section')]
    public function loadSection(string $section, SessionInterface $session, EntityManagerInterface $em, Request $request): Response
    {
        $patient = $session->get('patient', []);
        if (!$patient || !isset($patient['patient_id'])) {
            $this->logger->warning('No patient data in session, redirecting to login');
            return $this->redirectToRoute('app_patient_login');
        }
$coursesWithProfNames = [];
        $doctors = [];
        $homeworks = []; // Add variable for homeworks
        $postsWithCoachNames = [];
        if ( $section === 'appointments') {
            $doctors = $em->getRepository(Doctor::class)->findBy(['delete_date' => null]);
            $this->logger->info('Fetched ' . count($doctors) . ' doctors for ' . $section . ' section');
        } elseif ($section === 'motivation') {
            $posts = $em->getRepository(Post::class)->findBy([], ['createdAt' => 'DESC']);
            $this->logger->info('Fetched ' . count($posts) . ' posts for motivation section');
            foreach ($posts as $post) {
                $coach = $em->getRepository(Coach::class)->find($post->getCoachId());
                $postsWithCoachNames[] = [
                    'post' => $post,
                    'coach_name' => $coach ? $coach->getFull_name() : 'Unknown Coach',
                ];
            }
        }
        elseif ($section === 'coursesList') {
        $courses = $em->getRepository(Cours::class)->findBy([], ['createdAt' => 'DESC']);
        $this->logger->info('Fetched ' . count($courses) . ' courses for coursesList section');
        foreach ($courses as $course) {
            $prof = $em->getRepository(Prof::class)->find($course->getId());
            $coursesWithProfNames[] = [
                'course' => $course,
                'prof_name' => $prof ? $prof->getFull_name() : 'Unknown Professor',
            ];
        }
    }
elseif ($section === 'homework') {
            $homeworks = $em->getRepository(Homework::class)->findBy(
                ['patient_id' => $patient['patient_id']],
                ['homework_order' => 'ASC']
            );
            $this->logger->info('Fetched ' . count($homeworks) . ' homeworks for patient ID ' . $patient['patient_id'] . ' in homework section');
        }

 $tasks = [];
        $patientRecords = [];
        $appointments = [];
        if ($section === 'home') {
            $patientRecords = $em->getRepository(Patient::class)->findBy([
                'patient_id' => $patient['patient_id'] ?? null,
                'date_delete' => null,
            ]);
            $this->logger->info('Fetched ' . count($patientRecords) . ' patient records for home section');

            $queryBuilder = $em->getRepository(Appointment::class)->createQueryBuilder('a')
                ->where('a.patient_id = :patient_id')
                ->andWhere('a.date_delete IS NULL OR a.date_delete = :invalid_date')
                ->setParameter('patient_id', $patient['patient_id'] ?? null)
                ->setParameter('invalid_date', '0000-00-00')
                ->orderBy('a.schedule', 'ASC');

            $appointments = $queryBuilder->getQuery()->getResult();
            $this->logger->info('Fetched ' . count($appointments) . ' appointments for patient ID ' . ($patient['patient_id'] ?? 'unknown'));
        }

        $payments = [];
        if ($section === 'payments') {
            $queryBuilder = $em->getRepository(Payment::class)->createQueryBuilder('p')
                ->where('p.patient_id = :patient_id')
                ->setParameter('patient_id', $patient['patient_id'] ?? null)
                ->orderBy('p.date', 'DESC');

            $payments = $queryBuilder->getQuery()->getResult();
            $this->logger->info('Fetched ' . count($payments) . ' payments for patient ID ' . ($patient['patient_id'] ?? 'unknown'));
        }

        $fullPatient = null;
        if ($section === 'payments' || $section === 'settings' || $section === 'appointments' || $section === 'chatbot') {
            $patientId = $patient['id'];
            $fullPatient = $em->getRepository(Patient::class)->find($patientId);
            if (!$fullPatient) {
                $this->logger->error('Patient ID ' . $patientId . ' not found for ' . $section . ' section');
            }
        }

        $chatbotResponse = null;
        if ($section === 'chatbot' && $request->isMethod('POST')) {
            $userInput = $request->request->get('user_input');
            if ($userInput) {
                $chatbotResponse = $this->getOllamaResponse($userInput);
            }
        }
elseif ($section === 'activity') {
            $tasks = $em->getRepository(className: Task::class)->findBy(
                ['patient_id' => $patient['patient_id']],
                ['task_order' => 'ASC']
            );
            $this->logger->info('Fetched ' . count($tasks) . ' tasks for patient ID ' . $patient['patient_id'] . ' in activity section');
        }
        $template = match ($section) {
            'home' => 'patient_dashboard/_home.html.twig',
            'review' => 'patient_dashboard/_review.html.twig',
            'appointments' => 'patient_dashboard/_appointments.html.twig',
            'games' => 'patient_dashboard/_games.html.twig',
            'settings' => 'patient_dashboard/_settings.html.twig',
            'payments' => 'patient_dashboard/_payments.html.twig',
            'chatbot' => 'patient_dashboard/_chatbot.html.twig',
            'motivation' => 'patient_dashboard/_motivation.html.twig',
            'messages' => 'patient_dashboard/_messages.html.twig',
            'activity' => 'patient_dashboard/_activity.html.twig',
            'homework' => 'patient_dashboard/_homework.html.twig',
            'coursesList' => 'patient_dashboard/_coursesList.html.twig',
            default => throw $this->createNotFoundException('Section not found'),
        };

        return $this->render($template, [
            'patient' => $patient,
            'patient_records' => $patientRecords,
            'full_patient' => $fullPatient,
            'doctors' => $doctors,
            'appointments' => $appointments,
            'payments' => $payments,
            'chatbot_response' => $chatbotResponse,
            'posts' => $postsWithCoachNames,
            'tasks' => $tasks,
            'homeworks' => $homeworks,
            'courses' => $coursesWithProfNames, // Added for coursesList
        ]);
    }
#[Route('/patient/homework/complete/{homeworkId}', name: 'app_patient_complete_homework', methods: ['POST'])]
    public function completeHomework(int $homeworkId, Request $request, SessionInterface $session, EntityManagerInterface $em): Response
    {
        $patientData = $session->get('patient', []);
        if (!$patientData || !isset($patientData['patient_id'])) {
            $this->logger->warning('No patient data in session, redirecting to login');
            return $this->redirectToRoute('app_patient_login');
        }

        $homework = $em->getRepository(Homework::class)->findOneBy([
            'id' => $homeworkId,
            'patient_id' => $patientData['patient_id']
        ]);

        if (!$homework) {
            $this->logger->error('Homework ID ' . $homeworkId . ' not found or does not belong to patient ID ' . $patientData['patient_id']);
            $this->addFlash('error', 'Homework not found.');
            return $this->redirectToRoute('app_patient_dashboard_section', ['section' => 'homework']);
        }

        try {
            $isCompleted = $request->request->get('isCompleted') === '1';
            $homework->setIsCompleted($isCompleted);
            $em->persist($homework);
            $em->flush();

            $this->logger->info('Homework ID ' . $homeworkId . ' marked as ' . ($isCompleted ? 'completed' : 'incomplete') . ' for patient ID ' . $patientData['patient_id']);
            $this->addFlash('success', 'Homework status updated successfully!');
        } catch (\Exception $e) {
            $this->logger->error('Failed to update homework ID ' . $homeworkId . ': ' . $e->getMessage());
            $this->addFlash('error', 'Failed to update homework status.');
        }

        return $this->redirectToRoute('app_patient_dashboard_section', ['section' => 'homework']);
    }


#[Route('/patient/task/complete/{taskId}', name: 'app_patient_complete_task', methods: ['POST'])]
public function completeTask(int $taskId, Request $request, SessionInterface $session, EntityManagerInterface $em): Response
{
    // Check if patient is logged in
    $patientData = $session->get('patient', []);
    if (!$patientData || !isset($patientData['patient_id'])) {
        $this->logger->warning('No patient data in session, redirecting to login');
        return $this->redirectToRoute('app_patient_login');
    }

    // Find the task by ID and ensure it belongs to the patient
    $task = $em->getRepository(Task::class)->findOneBy([
        'id' => $taskId,
        'patient_id' => $patientData['patient_id']
    ]);

    if (!$task) {
        $this->logger->error('Task ID ' . $taskId . ' not found or does not belong to patient ID ' . $patientData['patient_id']);
        $this->addFlash('error', 'Task not found.');
        return $this->redirectToRoute('app_patient_dashboard_section', ['section' => 'activity']);
    }

    try {
        // Get the isCompleted value from the form
        $isCompleted = $request->request->get('isCompleted') === '1';

        // Update task completion status
        $task->setIsCompleted($isCompleted);
        $em->persist($task);
        $em->flush();

        $this->logger->info('Task ID ' . $taskId . ' marked as ' . ($isCompleted ? 'completed' : 'incomplete') . ' for patient ID ' . $patientData['patient_id']);
        $this->addFlash('success', 'Task status updated successfully!');
    } catch (\Exception $e) {
        $this->logger->error('Failed to update task ID ' . $taskId . ': ' . $e->getMessage());
        $this->addFlash('error', 'Failed to update task status.');
    }

    // Redirect back to the activity section
    return $this->redirectToRoute('app_patient_dashboard_section', ['section' => 'activity']);
}
 #[Route('/patient/uploadphoto', name: 'app_patient_upload_photo', methods: ['POST'])]
    public function uploadPhoto(Request $request, SessionInterface $session, EntityManagerInterface $em): Response
    {
        $patientData = $session->get('patient', []);
        if (!$patientData || !isset($patientData['patient_id'])) {
            $this->logger->warning('No patient data in session, redirecting to login');
            return $this->redirectToRoute('app_patient_login');
        }

        $patient = $em->getRepository(Patient::class)->findOneBy(['patient_id' => $patientData['patient_id']]);
        if (!$patient) {
            $this->logger->error('Patient ID ' . $patientData['patient_id'] . ' not found');
            return $this->redirectToRoute('app_patient_login');
        }

        $file = $request->files->get('photo');
        if (!$file) {
            $this->logger->warning('No file uploaded for patient ID ' . $patientData['patient_id']);
            return $this->render('patient_dashboard/_settings.html.twig', [
                'patient' => [
                    'id' => $patient->getId(),
                    'patient_id' => $patient->getPatient_id(),
                    'full_name' => $patient->getFull_name(),
                    'mobile_number' => $patient->getMobile_number(),
                    'gender' => $patient->getGender(),
                    'address' => $patient->getAddress(),
                    'image' => $patient->getImage() ?: 'https://placehold.co/40x40?text=PDP',
                ],
                'error' => 'No file uploaded.',
            ]);
        }

        if (!$file->isValid() || !in_array($file->getMimeType(), ['image/jpeg', 'image/png', 'image/gif'])) {
            $this->logger->warning('Invalid file type uploaded for patient ID ' . $patientData['patient_id']);
            return $this->render('patient_dashboard/_settings.html.twig', [
                'patient' => [
                    'id' => $patient->getId(),
                    'patient_id' => $patient->getPatient_id(),
                    'full_name' => $patient->getFull_name(),
                    'mobile_number' => $patient->getMobile_number(),
                    'gender' => $patient->getGender(),
                    'address' => $patient->getAddress(),
                    'image' => $patient->getImage() ?: 'https://placehold.co/40x40?text=PDP',
                ],
                'error' => 'Invalid file type. Only JPEG, PNG, and GIF are allowed.',
            ]);
        }

        try {
            $fileName = md5(uniqid()) . '.' . $file->guessExtension();
            $file->move(
                $this->getParameter('kernel.project_dir') . '/public/uploads/patient_photos',
                $fileName
            );

            $patient->setImage('/uploads/patient_photos/' . $fileName);
            $em->persist($patient);
            $em->flush();

            $session->set('patient', [
                'id' => $patient->getId(),
                'patient_id' => $patient->getPatient_id(),
                'full_name' => $patient->getFull_name(),
                'mobile_number' => $patient->getMobile_number(),
                'gender' => $patient->getGender(),
                'address' => $patient->getAddress(),
                'image' => $patient->getImage(),
            ]);

            $this->logger->info('Photo uploaded successfully for patient ID ' . $patientData['patient_id']);
        } catch (FileException $e) {
            $this->logger->error('Failed to upload photo for patient ID ' . $patientData['patient_id'] . ': ' . $e->getMessage());
            return $this->render('patient_dashboard/_settings.html.twig', [
                'patient' => [
                    'id' => $patient->getId(),
                    'patient_id' => $patient->getPatient_id(),
                    'full_name' => $patient->getFull_name(),
                    'mobile_number' => $patient->getMobile_number(),
                    'gender' => $patient->getGender(),
                    'address' => $patient->getAddress(),
                    'image' => $patient->getImage() ?: 'https://placehold.co/40x40?text=PDP',
                ],
                'error' => 'Failed to upload photo.',
            ]);
        }

        return $this->redirectToRoute('app_patient_dashboard_section', ['section' => 'settings']);
    }
  #[Route('/patient/submit-review', name: 'app_submit_review', methods: ['POST'])]
    public function submitReview(Request $request, SessionInterface $session, EntityManagerInterface $em): Response
    {
        $patientData = $session->get('patient', []);
        if (!$patientData || !isset($patientData['patient_id'])) {
            $this->logger->warning('No patient data in session, redirecting to login');
            return $this->redirectToRoute('app_patient_login');
        }

        $patient = $em->getRepository(Patient::class)->findOneBy(['patient_id' => $patientData['patient_id']]);
        if (!$patient) {
            $this->logger->warning('Patient ID ' . $patientData['patient_id'] . ' not found');
            return $this->redirectToRoute('app_patient_login');
        }

        $patientName = $request->request->get('patient_name');
        $appointmentDate = $request->request->get('appointment_date');
        $rating = $request->request->get('rating');
        $reviewText = $request->request->get('review_text');

        // Validate input
        if (!$patientName || !$appointmentDate || !$rating || !$reviewText) {
            $this->logger->warning('Missing required review fields for patient ID ' . $patientData['patient_id']);
            $this->addFlash('error', 'Please fill in all required fields.');
            return $this->redirectToRoute('app_patient_dashboard_section', ['section' => 'review']);
        }

        try {
            $review = new Review();
            $review->setPatientName($patientName);
            $review->setAppointmentDate(new \DateTime($appointmentDate));
            $review->setRating((int) $rating);
            $review->setReviewText($reviewText);

            $em->persist($review);
            $em->flush();

            $this->logger->info('Review submitted successfully for patient ID ' . $patientData['patient_id']);
            $this->addFlash('success', 'Review submitted successfully!');
        } catch (\Exception $e) {
            $this->logger->error('Failed to submit review for patient ID ' . $patientData['patient_id'] . ': ' . $e->getMessage());
            $this->addFlash('error', 'Failed to submit review. Please try again.');
        }

        return $this->redirectToRoute('app_patient_dashboard_section', ['section' => 'review']);
    }
    #[Route('/patient/process-payment/{paymentId}', name: 'app_process_payment', methods: ['POST'])]
    public function processPayment(int $paymentId, Request $request, EntityManagerInterface $em, SessionInterface $session): Response
    {
        $patient = $session->get('patient', []);
        if (!$patient) {
            $this->logger->warning('No patient data in session, redirecting to login');
            return $this->redirectToRoute('app_patient_login');
        }

        $payment = $em->getRepository(Payment::class)->find($paymentId);
        if (!$payment) {
            $this->logger->error('Payment ID ' . $paymentId . ' not found');
            $this->addFlash('error', 'Payment not found.');
            return $this->redirectToRoute('app_patient_dashboard_section', ['section' => 'payments']);
        }

        $amount = $payment->getTotal_price();
        $patientId = $patient['patient_id'];

        try {
            Stripe::setApiKey('sk_test_51R19kHHJiJV0Z4FudkPJ492FhXd8dW1cIt22baOgoI48wEFoE2HN1aD53OO06rQszsSeVNxYB2MgA2AFQzZVsGDz00G83s6TVN');

            $session = Session::create([
                'mode' => 'payment',
                'success_url' => $this->generateUrl('app_payment_success', [], UrlGeneratorInterface::ABSOLUTE_URL) . '?session_id={CHECKOUT_SESSION_ID}',
                'cancel_url' => $this->generateUrl('app_payment_cancel', [], UrlGeneratorInterface::ABSOLUTE_URL),
                'line_items' => [[
                    'quantity' => 1,
                    'price_data' => [
                        'currency' => 'eur',
                        'unit_amount' => (int) ($amount * 100),
                        'product_data' => [
                            'name' => 'Medical Appointment Payment',
                        ],
                    ],
                ]],
                'metadata' => [
                    'payment_id' => $paymentId, // Store paymentId in metadata
                ],
            ]);

            return $this->redirect($session->url);
        } catch (\Exception $e) {
            $this->logger->error('Payment processing failed: ' . $e->getMessage());
            $this->addFlash('error', 'Payment processing failed. Please try again.');
            return $this->redirectToRoute('app_patient_dashboard_section', ['section' => 'payments']);
        }
    }


    #[Route('/patient/payment-success', name: 'app_payment_success')]
    public function paymentSuccess(Request $request, EntityManagerInterface $em, SessionInterface $session): Response
    {
        $patient = $session->get('patient', []);
        if (!$patient) {
            $this->logger->warning('No patient data in session, redirecting to login');
            return $this->redirectToRoute('app_patient_login');
        }

        // Retrieve the Stripe session ID from the query parameter
        $sessionId = $request->query->get('session_id');
        if (!$sessionId) {
            $this->logger->error('Stripe session ID not provided in success redirect');
            $this->addFlash('error', 'Payment verification failed. Missing session ID.');
            return $this->redirectToRoute('app_patient_dashboard_section', ['section' => 'payments']);
        }

        try {
            Stripe::setApiKey('sk_test_51R19kHHJiJV0Z4FudkPJ492FhXd8dW1cIt22baOgoI48wEFoE2HN1aD53OO06rQszsSeVNxYB2MgA2AFQzZVsGDz00G83s6TVN');
            $stripeSession = Session::retrieve($sessionId);

            // Get paymentId from metadata
            $paymentId = $stripeSession->metadata['payment_id'] ?? null;
            if (!$paymentId) {
                $this->logger->error('Payment ID not found in Stripe session metadata');
                $this->addFlash('error', 'Payment verification failed. Missing payment ID.');
                return $this->redirectToRoute('app_patient_dashboard_section', ['section' => 'payments']);
            }

            $patientId = $patient['id'];
            $fullPatient = $em->getRepository(Patient::class)->find($patientId);
            $payment = $em->getRepository(Payment::class)->find($paymentId);

            if ($fullPatient && $payment) {
                $fullPatient->setStatus_pay('Paid');
                $payment->setDate_pay(new \DateTime()); // Update date_pay to current date
                $em->persist($fullPatient);
                $em->persist($payment);
                $em->flush();

                $this->logger->info('Payment status updated successfully for patient ID ' . $patientId . ' and payment ID ' . $paymentId);
                $this->addFlash('success', 'Payment status updated successfully!');
            } else {
                $this->logger->error('Patient or Payment not found for update: Patient ID ' . $patientId . ', Payment ID ' . $paymentId);
                $this->addFlash('error', 'Failed to update payment status due to missing data.');
            }
        } catch (\Exception $e) {
            $this->logger->error('Failed to update payment status: ' . $e->getMessage());
            $this->addFlash('error', 'Failed to update payment status.');
        }

        return $this->redirectToRoute('app_patient_dashboard_section', ['section' => 'payments']);
    }

    #[Route('/patient/payment-cancel', name: 'app_payment_cancel')]
    public function paymentCancel(): Response
    {
        $this->addFlash('error', 'Payment was cancelled.');
        return $this->redirectToRoute('app_patient_dashboard_section', ['section' => 'payments']);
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
        $email = $request->request->get('email');
        $gender = $request->request->get('gender');
        $password = $request->request->get('password');
        $address = $request->request->get('address');

        if ($fullName !== null) {
            $patient->setFull_name($fullName);
        }
        if ($mobileNumber !== null) {
            $patient->setMobile_number($mobileNumber);
        }
        if ($email !== null) {
            $patient->setEmail($email);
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

    #[Route('/patient/patientDashboard/chatbot/stream', name: 'app_chatbot_stream', methods: ['GET', 'POST'])]
    public function streamChatbot(Request $request): StreamedResponse
    {
        $userInput = $request->request->get('user_input');
        if (!$userInput && $request->getMethod() === 'POST') {
            return new StreamedResponse(function () {
                echo "data: " . json_encode(['response' => 'Veuillez entrer une requête.']) . "\n\n";
                flush();
            }, 200, ['Content-Type' => 'text/event-stream']);
        }

        return new StreamedResponse(function () use ($userInput) {
            $ollamaApiUrl = $_ENV['OLLAMA_API_URL'] ?? 'http://127.0.0.1:11435/api/generate';
            $guidance = 'ne reponds qu\'aux questions médicales : ';
            $payload = ['model' => 'llama3.2', 'prompt' => $guidance . $userInput, 'stream' => true];

            try {
                $response = $this->httpClient->request('POST', $ollamaApiUrl, [
                    'json' => $payload,
                    'stream' => true,
                ]);

                $fullResponse = '';
                foreach ($this->httpClient->stream($response) as $chunk) {
                    $line = trim($chunk->getContent());
                    if ($line) {
                        $json = json_decode($line, true);
                        if (isset($json['response'])) {
                            $partialResponse = $json['response'];
                            if (strpos($partialResponse, '<think>') === false && strpos($partialResponse, '</think>') === false) {
                                $fullResponse .= $partialResponse;
                                echo "data: " . json_encode(['response' => $partialResponse]) . "\n\n";
                                flush();
                            }
                        }
                        if (isset($json['done']) && $json['done']) {
                            echo "data: " . json_encode(['done' => true]) . "\n\n";
                            flush();
                            break;
                        }
                    }
                }

                if (!$fullResponse) {
                    echo "data: " . json_encode(['response' => 'Aucune réponse valide reçue.']) . "\n\n";
                    flush();
                }
            } catch (\Exception $e) {
                $this->logger->error('Ollama API streaming failed: ' . $e->getMessage());
                echo "data: " . json_encode(['response' => 'Erreur de connexion à l\'API Ollama: ' . $e->getMessage()]) . "\n\n";
                flush();
            }
            echo "event: close\n\n";
            flush();
        }, 200, [
            'Content-Type' => 'text/event-stream',
            'Cache-Control' => 'no-cache',
            'Connection' => 'keep-alive',
        ]);
    }

    private function getOllamaResponse(string $userInput): ?string
    {
        $ollamaApiUrl = $_ENV['OLLAMA_API_URL'] ?? 'http://127.0.0.1:11435/api/generate';
        $guidance = 'ne reponds qu\'aux questions médicales : ';
        $payload = [
            'model' => 'llama3.2',
            'prompt' => $guidance . $userInput,
            'stream' => false,
        ];

        try {
            $response = $this->httpClient->request('POST', $ollamaApiUrl, [
                'json' => $payload,
            ]);

            $fullResponse = '';
            $body = $response->getContent();
            $lines = explode("\n", $body);

            foreach ($lines as $line) {
                $line = trim($line);
                if ($line) {
                    $json = json_decode($line, true);
                    if (isset($json['response'])) {
                        $partialResponse = $json['response'];
                        if (strpos($partialResponse, '<think>') === false && strpos($partialResponse, '</think>') === false) {
                            $fullResponse .= $partialResponse;
                        }
                    }
                    if (isset($json['done']) && $json['done']) {
                        break;
                    }
                }
            }

            return $fullResponse ?: 'Aucune réponse valide reçue.';
        } catch (\Exception $e) {
            $this->logger->error('Ollama API request failed: ' . $e->getMessage());
            return 'Erreur de connexion à l\'API Ollama.';
        }
    }
  
}
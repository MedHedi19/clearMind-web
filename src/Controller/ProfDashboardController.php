<?php

namespace App\Controller;

use App\Entity\Appointment;
use App\Entity\Coach;
use App\Entity\Cours;
use App\Entity\Doctor;
use App\Entity\Homework;
use App\Entity\Patient;
use App\Entity\Payment;
use App\Entity\Prof;
use Psr\Log\LoggerInterface;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\File\Exception\FileException;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\Session\SessionInterface;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\HttpFoundation\JsonResponse;

final class ProfDashboardController extends AbstractController
{
     private LoggerInterface $logger;
     private $entityManager;
       public function __construct(LoggerInterface $logger,EntityManagerInterface $entityManager)
    {
        $this->logger = $logger;
                $this->entityManager = $entityManager;

    }

     #[Route('/prof/profDashboard', name: 'app_prof_dashboard')]
public function dashboard(SessionInterface $session, EntityManagerInterface $em): Response
    {
        $profData = $session->get('prof', []);
        if (!$profData || !isset($profData['prof_id'])) {
            $this->logger->warning('No prof data or prof_id in session, redirecting to login');
            return $this->redirectToRoute('app_prof_login');
        }

        $profId = $profData['prof_id'];
        $this->logger->info("Fetching Prof with prof_id: $profId");
        $prof = $em->getRepository(Prof::class)->findOneBy(['prof_id' => $profId]);
        if (!$prof) {
            $this->logger->error("Prof with prof_id $profId not found in database");
            return $this->redirectToRoute('app_prof_login');
        }
        $this->logger->info("Prof full_name: " . ($prof->getFull_name() ?? 'Not set'));
        $this->logger->info("Prof image: " . ($prof->getImage() ?? 'Not set')); // Debug image

        // Update session with image
        $session->set('prof', [
            'prof_id' => $prof->getProf_id(),
            'full_name' => $prof->getFull_name(),
            'username' => $prof->getUsername(),
            'email' => $prof->getEmail(),
            'image' => $prof->getImage(),
        ]);

          // Compute chartData for the home section
        $chartData = [];
        $stats = [];

        // Stats for top section
        $stats['totalProf'] = $em->getRepository(Prof::class)->count([]); // Changed to count all Profs
        $stats['totalPatients'] = $em->getRepository(Patient::class)->count([]);
        $stats['activePatients'] = $em->getRepository(Patient::class)->count(['status' => 'Active']);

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

        // Homework stats
        $stats['totalHomework'] = $em->getRepository(Homework::class)->count([]);
        $stats['completedHomework'] = $em->createQueryBuilder()
            ->select('COUNT(h.id)')
            ->from(Homework::class, 'h')
            ->where('h.isCompleted = :completed')
            ->setParameter('completed', true)
            ->getQuery()
            ->getSingleScalarResult();

        return $this->render('prof_dashboard/index.html.twig', [
            'prof' => $prof,
            'stats' => $stats,
            'chartData' => $chartData,
        ]);
    }

#[Route('/prof/profDashboard/{section}', name: 'app_prof_dashboard_section')]
public function loadSection(
    string $section,
    SessionInterface $session,
    EntityManagerInterface $em,
    LoggerInterface $logger
): Response {
    $prof = $session->get('prof', []);
    if (!$prof || !isset($prof['prof_id'])) {
        $logger->warning('No prof data or prof_id in session, redirecting to login');
        return $this->redirectToRoute('app_prof_login');
    }

    $profId = $prof['prof_id'];
    $logger->info("Fetching Prof with prof_id: $profId");
    $fullProf = $em->getRepository(Prof::class)->findOneBy(['prof_id' => $profId]);
    if (!$fullProf) {
        $logger->error("Prof with prof_id $profId not found in database");
        return $this->redirectToRoute('app_prof_login');
    }
    $logger->info("Prof full_name: " . ($fullProf->getFull_name() ?? 'Not set'));

    $patients = [];
    $stats = [];
    $chartData = [];
    $coursData = [];

    if ($section === 'home') {
            // Stats for top section
            $stats['totalProf'] = $em->getRepository(Prof::class)->count([]); // Changed to count all Profs
            $stats['totalPatients'] = $em->getRepository(Patient::class)->count([]);
            $stats['activePatients'] = $em->getRepository(Patient::class)->count(['status' => 'Active']);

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

            // Homework stats
            $stats['totalHomework'] = $em->getRepository(Homework::class)->count([]);
            $stats['completedHomework'] = $em->createQueryBuilder()
                ->select('COUNT(h.id)')
                ->from(Homework::class, 'h')
                ->where('h.isCompleted = :completed')
                ->setParameter('completed', true)
                ->getQuery()
                ->getSingleScalarResult();
        } elseif ($section === 'cours') {
        // Fetch all courses
        $cours = $em->getRepository(Cours::class)->findBy([], ['createdAt' => 'DESC']);
        $logger->info('Loaded ' . count($cours) . ' courses');

        // Fetch all profs for the profIds in courses
        $profIds = array_unique(array_map(fn($c) => $c->getProfId(), $cours));
        $profs = $em->getRepository(Prof::class)->findBy(['prof_id' => $profIds]);
        $profMap = [];
        foreach ($profs as $prof) {
            $profMap[$prof->getProf_id()] = $prof->getFull_name() ?? 'Unknown Professor';
        }
        $logger->info('Loaded ' . count($profs) . ' professors for courses');

        // Combine courses with professor names
        foreach ($cours as $c) {
            $coursData[] = [
                'cours' => $c,
                'prof_name' => $profMap[$c->getProfId()] ?? 'Unknown Professor',
            ];
        }
    } elseif ($section === 'student') {
        $patients = $em->getRepository(Patient::class)->findAll();
        $logger->info('Loaded ' . count($patients) . ' patients from the database');
    }

    $template = match ($section) {
        'home' => 'prof_dashboard/_home.html.twig',
        'student' => 'prof_dashboard/_student.html.twig',
        'cours' => 'prof_dashboard/_cours.html.twig',
        'settings' => 'prof_dashboard/_settings.html.twig',
        default => throw $this->createNotFoundException('Section not found'),
    };

    return $this->render($template, [
        'prof' => $fullProf,
        'patients' => $patients,
        'stats' => $stats,
        'chartData' => $chartData,
        'coursData' => $coursData,
    ]);
}


#[Route('/prof/update-profile', name: 'app_prof_update_profile', methods: ['POST'])]
public function updateProfile(Request $request, SessionInterface $session, EntityManagerInterface $em, LoggerInterface $logger): Response
{
    $profData = $session->get('prof', []);
    if (!$profData) {
        $logger->warning('No prof data in session, redirecting to login');
        return $this->redirectToRoute('app_prof_login');
    }
    $profId = $profData['prof_id'];

    $prof = $em->getRepository(Prof::class)->findOneBy(['prof_id' => $profId]);
    if (!$prof) {
        $logger->error('Prof ID ' . $profId . ' not found');
        return $this->redirectToRoute('app_prof_login');
    }

    $fullName = $request->request->get('full_name');
    $username = $request->request->get('username');
    $email = $request->request->get('email');
    $gender = $request->request->get('gender');
    $password = $request->request->get('password');

    if ($fullName !== null) {
        $prof->setFull_name($fullName);
    }
    if ($username !== null) {
        $prof->setUsername($username);
    }
    if ($email !== null) {
        $prof->setEmail($email);
    }
    if ($gender !== null) {
        $prof->setGender($gender);
    }
    if ($password !== null && $password !== '') {
        $prof->setPassword($password);
        $logger->info('Password updated for prof ID ' . $profId);
    }

    try {
        $em->persist($prof);
        $em->flush();
        $logger->info('Profile updated for prof ID ' . $profId);
    } catch (\Exception $e) {
        $logger->error('Failed to update profile for prof ID ' . $profId . ': ' . $e->getMessage());
        throw $e;
    }

    $session->set('prof', [
        'prof_id' => $prof->getProf_id(),
        'full_name' => $prof->getFull_name(),
        'username' => $prof->getUsername(),
        'email' => $prof->getEmail(),
    ]);

    return $this->redirectToRoute('app_prof_dashboard_section', ['section' => 'settings']);
}

 #[Route('/prof/uploadphoto', name: 'app_prof_upload_photo', methods: ['POST'])]
    public function uploadPhoto(Request $request, SessionInterface $session, EntityManagerInterface $em): Response
    {
        $profData = $session->get('prof', []);
        if (!$profData || !isset($profData['prof_id'])) {
            $this->logger->warning('No prof data in session, redirecting to login');
            return $this->redirectToRoute('app_prof_login');
        }

        $prof = $em->getRepository(Prof::class)->findOneBy(['prof_id' => $profData['prof_id']]);
        if (!$prof) {
            $this->logger->error('Prof ID ' . $profData['prof_id'] . ' not found');
            return $this->redirectToRoute('app_prof_login');
        }

        $file = $request->files->get('photo');
        if (!$file) {
            $this->logger->warning('No file uploaded for prof ID ' . $profData['prof_id']);
            return $this->render('prof_dashboard/_settings.html.twig', [
                'prof' => $prof,
                'patients' => [],
                'error' => 'No file uploaded.',
            ]);
        }

        if (!$file->isValid() || !in_array($file->getMimeType(), ['image/jpeg', 'image/png', 'image/gif'])) {
            $this->logger->warning('Invalid file type uploaded for prof ID ' . $profData['prof_id']);
            return $this->render('prof_dashboard/_settings.html.twig', [
                'prof' => $prof,
                'patients' => [],
                'error' => 'Invalid file type. Only JPEG, PNG, and GIF are allowed.',
            ]);
        }

        try {
            $fileName = md5(uniqid()) . '.' . $file->guessExtension();
            $file->move(
                $this->getParameter('kernel.project_dir') . '/public/uploads/prof_photos',
                $fileName
            );

            $prof->setImage('/uploads/prof_photos/' . $fileName);
            $em->persist($prof);
            $em->flush();

            $session->set('prof', [
                'id' => $prof->getId(),
                'prof_id' => $prof->getProf_id(),
                'full_name' => $prof->getFull_name(),
                'email' => $prof->getEmail(),
                'image' => $prof->getImage(),
            ]);

            $this->logger->info('Photo uploaded successfully for prof ID ' . $profData['prof_id']);
        } catch (FileException $e) {
            $this->logger->error('Failed to upload photo for prof ID ' . $profData['prof_id'] . ': ' . $e->getMessage());
            return $this->render('prof_dashboard/_settings.html.twig', [
                'prof' => $prof,
                'patients' => [],
                'error' => 'Failed to upload photo.',
            ]);
        }

        return $this->redirectToRoute('app_prof_dashboard_section', ['section' => 'settings']);
    }
#[Route('/prof/create-cours', name: 'app_prof_create_cours', methods: ['POST'])]
    public function createCours(
        Request $request,
        SessionInterface $session,
        EntityManagerInterface $em,
        LoggerInterface $logger
    ): Response {
        $prof = $session->get('prof', []);
        if (!$prof || !isset($prof['prof_id'])) {
            $logger->warning('No prof data or prof_id in session, redirecting to login');
            return $this->redirectToRoute('app_prof_login');
        }

        $profId = $prof['prof_id'];
        $logger->info("Creating new cours for prof_id: $profId");

        $fullProf = $em->getRepository(Prof::class)->findOneBy(['prof_id' => $profId]);
        if (!$fullProf) {
            $logger->error("Prof with prof_id $profId not found in database");
            return $this->redirectToRoute('app_prof_login');
        }

        $content = $request->request->get('content');
        $videoLink = $request->request->get('video_link');

        if (!$content) {
            $logger->warning('No content provided for new cours');
            $this->addFlash('error', 'Content is required.');
            return $this->redirectToRoute('app_prof_dashboard_section', ['section' => 'cours']);
        }

        $cours = new Cours();
        $cours->setProfId($profId);
        $cours->setContent($content);
        $cours->setVideoLink($videoLink ?: null); // Set to null if empty
        $cours->setCreatedAt(new \DateTime());

        try {
            $em->persist($cours);
            $em->flush();
            $logger->info("Successfully created cours with ID: " . $cours->getId());
            $this->addFlash('success', 'Post created successfully.');
        } catch (\Exception $e) {
            $logger->error("Failed to create cours: " . $e->getMessage());
            $this->addFlash('error', 'Failed to create post. Please try again.');
        }

        return $this->redirectToRoute('app_prof_dashboard_section', ['section' => 'cours']);
    }
#[Route('/prof/homework/create', name: 'app_prof_create_homework', methods: ['POST'])]
    public function createHomework(Request $request): JsonResponse
    {
        // Get form data
        $patientId = $request->request->get('patient_id');
        $description = $request->request->get('description');

        // Validate input
        if (!$patientId || !is_numeric($patientId)) {
            return new JsonResponse([
                'success' => false,
                'message' => 'Invalid patient ID'
            ], 400);
        }

        if (!$description || strlen(trim($description)) === 0) {
            return new JsonResponse([
                'success' => false,
                'message' => 'Homework description is required'
            ], 400);
        }

        try {
            // Create new homework
            $homework = new Homework();
            $homework->setPatientId((int)$patientId);
            $homework->setDescription(trim($description));
            
            // Set homework order (get max homework_order for this patient + 1)
            $maxOrder = $this->entityManager
                ->getRepository(Homework::class)
                ->createQueryBuilder('h')
                ->select('COALESCE(MAX(h.homework_order), 0)')
                ->where('h.patient_id = :patientId')
                ->setParameter('patientId', $patientId)
                ->getQuery()
                ->getSingleScalarResult();
            
            $homework->setHomeworkOrder($maxOrder + 1);
            $homework->setIsCompleted(false);

            // Persist to database
            $this->entityManager->persist($homework);
            $this->entityManager->flush();

            return new JsonResponse([
                'success' => true,
                'message' => 'Homework created successfully',
                'homework' => [
                    'id' => $homework->getId(),
                    'patient_id' => $homework->getPatientId(),
                    'description' => $homework->getDescription(),
                    'homework_order' => $homework->getHomeworkOrder(),
                    'is_completed' => $homework->isCompleted()
                ]
            ], 201);

        } catch (\Exception $e) {
            return new JsonResponse([
                'success' => false,
                'message' => 'Failed to create homework: ' . $e->getMessage()
            ], 500);
        }
    }
     #[Route('/prof/homework/progress/{patientId}', name: 'app_prof_view_progress', methods: ['GET'])]
     #[Route('/prof/homework/progress/{patientId}', name: 'app_prof_view_progress', methods: ['GET'])]
    public function viewProgress(int $patientId, EntityManagerInterface $em): Response
    {
        $homeworks = $em->getRepository(Homework::class)->findBy([
            'patient_id' => $patientId,
        ], ['homework_order' => 'ASC']);

        return $this->render('prof_dashboard/_homework_progress_modal.html.twig', [
            'homeworks' => $homeworks,
            'patientId' => $patientId,
        ]);
    }
}
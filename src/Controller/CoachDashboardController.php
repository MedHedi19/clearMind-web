<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Session\SessionInterface;
use Doctrine\ORM\EntityManagerInterface;
use App\Entity\Coach;
use App\Entity\Patient;
use App\Entity\Program;
use App\Entity\Task;
use Psr\Log\LoggerInterface;
use Symfony\Component\HttpFoundation\File\Exception\FileException;

final class CoachDashboardController extends AbstractController
{
    private $logger;
    private $entityManager;

    public function __construct(LoggerInterface $logger, EntityManagerInterface $entityManager)
    {
        $this->logger = $logger;
                $this->entityManager = $entityManager;

    }

    #[Route('/coach/coachDashboard', name: 'app_coach_dashboard')]
    public function dashboard(SessionInterface $session): Response
    {
        $coach = $session->get('coach', []);
        if (!$coach) {
            $this->logger->warning('No coach data in session, redirecting to login');
            return $this->redirectToRoute('app_coach_login');
        }

        return $this->render('coach_dashboard/index.html.twig', [
            'coach' => $coach,
        ]);
    }

    #[Route('/coach/coachDashboard/{section}', name: 'app_coach_dashboard_section')]
    public function loadSection(string $section, SessionInterface $session, EntityManagerInterface $em): Response
    {
        $coach = $session->get('coach', []);
        if (!$coach || !isset($coach['coach_id'])) {
            $this->logger->warning('No coach data in session, redirecting to login');
            return $this->redirectToRoute('app_coach_login');
        }

        $fullCoach = null;
        $patients = [];

        if ($section === 'settings') {
            $coachId = $coach['coach_id'];
            $fullCoach = $em->getRepository(Coach::class)->findOneBy(['coach_id' => $coachId]);
            if (!$fullCoach) {
                $this->logger->error('Coach ID ' . $coachId . ' not found for settings section');
                return $this->redirectToRoute('app_coach_login');
            }
        } elseif ($section === 'patients') {
            $patients = $em->getRepository(Patient::class)->findAll();
        }

        $template = match ($section) {
            'home' => 'coach_dashboard/_home.html.twig',
            'patients' => 'coach_dashboard/_patients.html.twig',
            'accueil' => 'coach_dashboard/_accueil.html.twig',
            'settings' => 'coach_dashboard/_settings.html.twig',
            default => throw $this->createNotFoundException('Section not found'),
        };

        return $this->render($template, [
            'coach' => $fullCoach ?: $coach,
            'patients' => $patients,
            'error' => null,
        ]);
    }

    #[Route('/coach/update-profile', name: 'app_coach_update_profile', methods: ['POST'])]
    public function updateProfile(Request $request, SessionInterface $session, EntityManagerInterface $em): Response
    {
        $coachData = $session->get('coach', []);
        if (!$coachData) {
            $this->logger->warning('No coach data in session, redirecting to login');
            return $this->redirectToRoute('app_coach_login');
        }
        $coachId = $coachData['coach_id'];

        $coach = $em->getRepository(Coach::class)->findOneBy(['coach_id' => $coachId]);
        if (!$coach) {
            $this->logger->error('Coach ID ' . $coachId . ' not found');
            return $this->redirectToRoute('app_coach_login');
        }

        $fullName = $request->request->get('full_name');
        $email = $request->request->get('email');
        $mobileNumber = $request->request->get('mobile_number');
        $gender = $request->request->get('gender');
        $password = $request->request->get('password');

        if ($fullName !== null) {
            $coach->setFull_Name($fullName);
        }
        if ($email !== null) {
            $coach->setEmail($email);
        }
        if ($mobileNumber !== null) {
            $coach->setMobile_Number($mobileNumber);
        }
        if ($gender !== null) {
            $coach->setGender($gender);
        }
        if ($password !== null && $password !== '') {
            $coach->setPassword($password);
            $this->logger->info('Password updated for coach ID ' . $coachId);
        }

        try {
            $em->persist($coach);
            $em->flush();
            $this->logger->info('Profile updated for coach ID ' . $coachId);
        } catch (\Exception $e) {
            $this->logger->error('Failed to update profile for coach ID ' . $coachId . ': ' . $e->getMessage());
            throw $e;
        }

        $session->set('coach', [
            'id' => $coach->getId(),
            'coach_id' => $coach->getCoach_Id(),
            'full_name' => $coach->getFull_Name(),
            'email' => $coach->getEmail(),
            'mobile_number' => $coach->getMobile_Number(),
        ]);

        return $this->redirectToRoute('app_coach_dashboard_section', ['section' => 'settings']);
    }

    #[Route('/coach/program/create', name: 'app_coach_program_create', methods: ['POST'])]
    public function createProgram(Request $request, SessionInterface $session, EntityManagerInterface $em): Response
    {
        $coachData = $session->get('coach', []);
        if (!$coachData || !isset($coachData['coach_id'])) {
            $this->logger->warning('No coach data in session, redirecting to login');
            return $this->json(['success' => false, 'message' => 'Unauthorized'], 401);
        }

        $coach = $em->getRepository(Coach::class)->findOneBy(['coach_id' => $coachData['coach_id']]);
        if (!$coach) {
            $this->logger->error('Coach ID ' . $coachData['coach_id'] . ' not found');
            return $this->json(['success' => false, 'message' => 'Coach not found'], 404);
        }

        $patientId = $request->request->get('patient_id');
        $programName = $request->request->get('program_name');
        $programDescription = $request->request->get('program_description');
$tasks = $request->request->get('tasks') ?? [];

        if (!$patientId || !$programName) {
            $this->logger->warning('Missing required fields for program creation');
            return $this->json(['success' => false, 'message' => 'Missing required fields'], 400);
        }

        $patient = $em->getRepository(Patient::class)->find($patientId);
        if (!$patient) {
            $this->logger->error('Patient ID ' . $patientId . ' not found');
            return $this->json(['success' => false, 'message' => 'Patient not found'], 404);
        }

        $program = new Program();
        $program->setPatient($patient);
        $program->setCoach($coach);
        $program->setName($programName);
        $program->setDescription($programDescription ?: null);

        foreach ($tasks as $index => $taskData) {
            if (!isset($taskData['description']) || empty($taskData['description'])) {
                continue;
            }
            $task = new Task();
            $task->setDescription($taskData['description']);
            $task->setOrder($index + 1);
            $program->addTask($task);
        }

        try {
            $em->persist($program);
            $em->flush();
            $this->logger->info('Program created for patient ID ' . $patientId . ' by coach ID ' . $coachData['coach_id']);
            return $this->json(['success' => true, 'message' => 'Program created successfully']);
        } catch (\Exception $e) {
            $this->logger->error('Failed to create program for patient ID ' . $patientId . ': ' . $e->getMessage());
            return $this->json(['success' => false, 'message' => 'Failed to create program'], 500);
        }
    }
     #[Route('/coach/uploadphoto', name: 'app_coach_upload_photo', methods: ['POST'])]
    public function uploadPhoto(Request $request, SessionInterface $session, EntityManagerInterface $em): Response
    {
        $coachData = $session->get('coach', []);
        if (!$coachData || !isset($coachData['coach_id'])) {
            $this->logger->warning('No coach data in session, redirecting to login');
            return $this->redirectToRoute('app_coach_login');
        }

        $coach = $em->getRepository(Coach::class)->findOneBy(['coach_id' => $coachData['coach_id']]);
        if (!$coach) {
            $this->logger->error('Coach ID ' . $coachData['coach_id'] . ' not found');
            return $this->redirectToRoute('app_coach_login');
        }

        $file = $request->files->get('photo');
        if (!$file) {
            $this->logger->warning('No file uploaded for coach ID ' . $coachData['coach_id']);
            return $this->render('coach_dashboard/_settings.html.twig', [
                'coach' => $coach,
                'patients' => [],
                'error' => 'No file uploaded.',
            ]);
        }

        if (!$file->isValid() || !in_array($file->getMimeType(), ['image/jpeg', 'image/png', 'image/gif'])) {
            $this->logger->warning('Invalid file type uploaded for coach ID ' . $coachData['coach_id']);
            return $this->render('coach_dashboard/_settings.html.twig', [
                'coach' => $coach,
                'patients' => [],
                'error' => 'Invalid file type. Only JPEG, PNG, and GIF are allowed.',
            ]);
        }

        try {
            $fileName = md5(uniqid()) . '.' . $file->guessExtension();
            $file->move(
                $this->getParameter('kernel.project_dir') . '/public/uploads/coach_photos',
                $fileName
            );

            $coach->setImage('/uploads/coach_photos/' . $fileName);
            $em->persist($coach);
            $em->flush();

            $session->set('coach', [
                'id' => $coach->getId(),
                'coach_id' => $coach->getCoach_id(),
                'full_name' => $coach->getFull_name(),
                'email' => $coach->getEmail(),
                'mobile_number' => $coach->getMobile_number(),
                'image' => $coach->getImage(),
            ]);

            $this->logger->info('Photo uploaded successfully for coach ID ' . $coachData['coach_id']);
        } catch (FileException $e) {
            $this->logger->error('Failed to upload photo for coach ID ' . $coachData['coach_id'] . ': ' . $e->getMessage());
            return $this->render('coach_dashboard/_settings.html.twig', [
                'coach' => $coach,
                'patients' => [],
                'error' => 'Failed to upload photo.',
            ]);
        }

        return $this->redirectToRoute('app_coach_dashboard_section', ['section' => 'settings']);
    }
}
<?php

namespace App\Controller;

use App\Entity\Prof;
use App\Entity\Patient; 
use App\Entity\Cours;

use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\File\Exception\FileException;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\Session\SessionInterface;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\String\Slugger\SluggerInterface;

final class ProfDashboardController extends AbstractController
{
    private LoggerInterface $logger;

    public function __construct(LoggerInterface $logger)
    {
        $this->logger = $logger;
    }

    #[Route('/prof/profDashboard', name: 'app_prof_dashboard')]
    public function dashboard(SessionInterface $session): Response
    {
        
        $prof = $session->get('prof', []);
        if (!$prof || !isset($prof['prof_id'])) {
            $this->logger->warning('No prof data in session, redirecting to login');
            return $this->redirectToRoute('app_prof_login');
        }

        return $this->render('prof_dashboard/index.html.twig', [
            'prof' => $prof,
        ]);
    }
#[Route('/prof/profDashboard/{section}', name: 'app_prof_dashboard_section')]
public function loadSection(string $section, SessionInterface $session, EntityManagerInterface $em): Response
{
    $profData = $session->get('prof', []);
    if (!$profData || !isset($profData['prof_id'])) {
        $this->logger->warning('No prof data in session, redirecting to login');
        return $this->redirectToRoute('app_prof_login');
    }

    $prof = $em->getRepository(Prof::class)->findOneBy(['prof_id' => $profData['prof_id']]);
    if (!$prof) {
        $this->logger->error("Prof with prof_id {$profData['prof_id']} not found.");
        return $this->redirectToRoute('app_prof_login');
    }

    $template = match ($section) {
        'home' => 'prof_dashboard/_home.html.twig',
        'student' => 'prof_dashboard/_student.html.twig',
        'cours' => 'prof_dashboard/_cours.html.twig',
        'settings' => 'prof_dashboard/_settings.html.twig',
        default => throw $this->createNotFoundException('Section not found'),
    };

    $params = ['prof' => $prof];
    if ($section === 'cours') {
        $params['cours'] = $em->getRepository(Cours::class)->findBy(['prof' => $prof]);
        $params['patients'] = $em->getRepository(Patient::class)->findAll();
    }

    return $this->render($template, $params);
}
    #[Route('/prof/update-profile', name: 'app_prof_update_profile', methods: ['POST'])]
    public function updateProfile(Request $request, SessionInterface $session, EntityManagerInterface $em): Response
    {
        $profData = $session->get('prof', []);
        if (!$profData || !isset($profData['prof_id'])) {
            $this->logger->warning('No prof data in session, redirecting to login');
            return $this->redirectToRoute('app_prof_login');
        }

        $prof = $em->getRepository(Prof::class)->findOneBy(['prof_id' => $profData['prof_id']]);
        if (!$prof) {
            $this->logger->error('Prof not found in DB.');
            return $this->redirectToRoute('app_prof_login');
        }

        $prof->setFull_name($request->request->get('full_name', $prof->getFull_name()));
        $prof->setUsername($request->request->get('username', $prof->getUsername()));
        $prof->setEmail($request->request->get('email', $prof->getEmail()));
        $prof->setGender($request->request->get('gender', $prof->getGender()));

        if ($request->request->get('password')) {
            $prof->setPassword($request->request->get('password')); // hash in real app!
            $this->logger->info("Updated password for prof_id {$prof->getProf_id()}");
        }

        try {
            $em->persist($prof);
            $em->flush();

            $session->set('prof', [
                'prof_id' => $prof->getProf_id(),
                'full_name' => $prof->getFull_name(),
                'username' => $prof->getUsername(),
                'email' => $prof->getEmail(),
                'image' => $prof->getImage(),
            ]);

            $this->logger->info("Profile updated for prof_id {$prof->getProf_id()}");
        } catch (\Exception $e) {
            $this->logger->error('Error updating profile: ' . $e->getMessage());
            throw $e;
        }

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
            $this->logger->error('Prof not found in DB.');
            return $this->redirectToRoute('app_prof_login');
        }

        $file = $request->files->get('photo');
        if (!$file) {
            return $this->render('prof_dashboard/_settings.html.twig', [
                'prof' => $prof,
                'error' => 'No file uploaded.',
            ]);
        }

        if (!$file->isValid() || !in_array($file->getMimeType(), ['image/jpeg', 'image/png', 'image/gif'])) {
            return $this->render('prof_dashboard/_settings.html.twig', [
                'prof' => $prof,
                'error' => 'Invalid file type.',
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
                'prof_id' => $prof->getProf_id(),
                'full_name' => $prof->getFull_name(),
                'email' => $prof->getEmail(),
                'image' => $prof->getImage(),
            ]);

            $this->logger->info("Photo uploaded for prof_id {$prof->getProf_id()}");
        } catch (FileException $e) {
            $this->logger->error("Photo upload failed: " . $e->getMessage());
            return $this->render('prof_dashboard/_settings.html.twig', [
                'prof' => $prof,
                'error' => 'Upload error.',
            ]);
        }

        return $this->redirectToRoute('app_prof_dashboard_section', ['section' => 'settings']);
    }

    #[Route('/prof/{id}/upload', name: 'prof_upload_image', methods: ['POST'])]
    public function uploadImage(
        Request $request,
        Prof $prof,
        EntityManagerInterface $em,
        SluggerInterface $slugger
    ): Response {
        $file = $request->files->get('profile_image');

        if ($file) {
            $originalFilename = pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME);
            $safeFilename = $slugger->slug($originalFilename);
            $newFilename = $safeFilename . '-' . uniqid() . '.' . $file->guessExtension();

            try {
                $file->move(
                    $this->getParameter('profile_images_directory'),
                    $newFilename
                );
            } catch (FileException $e) {
                return new Response('Upload error', 500);
            }

            $prof->setImage('uploads/profils/' . $newFilename);
            $em->flush();

            return $this->redirect($request->headers->get('referer'));
        }

        return new Response('No file provided', 400);
    }#[Route('/prof/course/create', name: 'app_prof_create_course', methods: ['POST'])]
public function createCourse(Request $request, SessionInterface $session, EntityManagerInterface $em): Response
{
    $profData = $session->get('prof', []);
    if (!$profData || !array_key_exists('prof_id', $profData)) {
        $this->logger->warning('No prof data in session, redirecting to login');
        $this->addFlash('error', 'You must be logged in to create a course.');
        return $this->redirectToRoute('app_prof_login');
    }

    $profId = $profData['prof_id'];
    $prof = $em->getRepository(Prof::class)->findOneBy(['prof_id' => $profId]);
    if (!$prof) {
        $this->logger->error("Prof with prof_id {$profId} not found.");
        $this->addFlash('error', 'Prof not found. Please log in again.');
        return $this->redirectToRoute('app_prof_login');
    }

    // Validate CSRF token
    if (!$this->isCsrfTokenValid('create_course', $request->request->get('_csrf_token'))) {
        $this->addFlash('error', 'Invalid CSRF token.');
        return $this->redirectToRoute('app_prof_dashboard_section', ['section' => 'cours']);
    }

    $courseTitle = $request->request->get('title');
    $courseDescription = $request->request->get('description');
    $patientId = $request->request->get('patient_id');

    if (empty($courseTitle)) {
        $this->addFlash('error', 'Course title is required.');
        return $this->redirectToRoute('app_prof_dashboard_section', ['section' => 'cours']);
    }

    $course = new Cours();
    $course->setTitle($courseTitle);
    $course->setDescription($courseDescription ?: null);
    $course->setProf($prof);
    $course->setCreatedAt(new \DateTime());

    if ($patientId !== 'all') {
        $patient = $em->getRepository(Patient::class)->find($patientId);
        if (!$patient) {
            $this->addFlash('error', 'Selected patient not found.');
            return $this->redirectToRoute('app_prof_dashboard_section', ['section' => 'cours']);
        }
        $course->setPatient($patient);
    }

    try {
        $em->persist($course);
        $em->flush();
        $this->addFlash('success', 'Course created successfully!');
    } catch (\Exception $e) {
        $this->logger->error('Error creating course: ' . $e->getMessage());
        $this->addFlash('error', 'Failed to create course: ' . $e->getMessage());
    }

    return $this->redirectToRoute('app_prof_dashboard_section', ['section' => 'cours']);
}






}
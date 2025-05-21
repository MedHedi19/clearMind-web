<?php

namespace App\Controller;
use Symfony\Component\String\Slugger\SluggerInterface;

use App\Entity\Prof;
use Psr\Log\LoggerInterface;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\Session\SessionInterface;
use Symfony\Component\Routing\Annotation\Route;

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

        if (!$prof) {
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
    $prof = $session->get('prof', []);
    $profId = $prof['prof_id'];
    if (!$prof) {
        $this->logger->warning('No prof data in session, redirecting to login');
        return $this->redirectToRoute('app_prof_login');
    }

    $fullProf = null;
     if ($section === 'settings') {
            $profId = $prof['prof_id'];
            $fullProf = $em->getRepository(Prof::class)->find($profId);
            if (!$fullProf) {
                $this->logger->error('Admin ID ' . $profId . ' not found for settings section');
            }
        }
   

    $template = match ($section) {
        'home' => 'prof_dashboard/_home.html.twig',
        'student' => 'prof_dashboard/_student.html.twig',
        'cours' => 'prof_dashboard/_cours.html.twig',
        'settings' => 'prof_dashboard/_settings.html.twig',
        default => throw $this->createNotFoundException('Section not found'),
    };

    return $this->render($template, [
        'prof' => $fullProf ?: $prof,
    ]);
}
      
    
#[Route('/prof/update-profile', name: 'app_prof_update_profile', methods: ['POST'])]
    public function updateProfile(Request $request, SessionInterface $session, EntityManagerInterface $em): Response
    {
        $profData = $session->get('prof', []);
        if (!$profData) {
            $this->logger->warning('No prof data in session, redirecting to login');
            return $this->redirectToRoute('app_prof_login');
        }
        $profId = $profData['prof_id'];

        $prof = $em->getRepository(Prof::class)->find($profId);
        if (!$prof) {
            $this->logger->error('prof ID ' . $profId . ' not found');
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
            $this->logger->info('Password updated for prof ID ' . $profId);
        }

        try {
            $em->persist($prof);
            $em->flush();
            $this->logger->info('Profile updated for prof ID ' . $profId);
        } catch (\Exception $e) {
            $this->logger->error('Failed to update profile for prof ID ' . $profId . ': ' . $e->getMessage());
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
   
#[Route('/prof/{id}/upload', name: 'prof_upload_image', methods: ['POST'])]
public function uploadImage(Request $request, Prof $prof, EntityManagerInterface $em, SluggerInterface $slugger): Response
{
    $file = $request->files->get('profile_image');
    
    if ($file) {
        $originalFilename = pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME);
        $safeFilename = $slugger->slug($originalFilename);
        $newFilename = $safeFilename.'-'.uniqid().'.'.$file->guessExtension();

        try {
            $file->move(
                $this->getParameter('profile_images_directory'),
                $newFilename
            );
        } catch (FileException $e) {
            return new Response('Erreur de téléchargement', 500);
        }

        $prof->setImage('uploads/profils/' . $newFilename);
        $em->flush();

       return $this->redirect($request->headers->get('referer'));
    }

    return new Response('Aucun fichier fourni', 400);
}}
<?php

namespace App\Controller;

use App\Entity\Appointment;
use App\Entity\Coach;
use App\Entity\Doctor;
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

final class ProfDashboardController extends AbstractController
{
     private LoggerInterface $logger;
       public function __construct(LoggerInterface $logger)
    {
        $this->logger = $logger;
    }

     #[Route('/prof/profDashboard', name: 'app_prof_dashboard')]
    public function dashboard(SessionInterface $session, EntityManagerInterface $em): Response
    {
        $prof = $session->get('prof', []);

        if (!$prof) {
            $this->logger->warning('No prof data in session, redirecting to login');
            return $this->redirectToRoute('app_prof_login');
        }
  // Compute chartData for the home section
        $chartData = [];
        $stats = [];

        // Stats for top section
        $stats['activeStaff'] = $em->getRepository(Doctor::class)->count(['status' => 'Active']) +
                                $em->getRepository(Prof::class)->count(['status' => 'Active']) +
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
        $patients = [];

    $profId = $prof['prof_id'];
    $logger->info("Fetching Prof with prof_id: $profId");
    $fullProf = $em->getRepository(Prof::class)->findOneBy(['prof_id' => $profId]);
    if (!$fullProf) {
        $logger->error("Prof with prof_id $profId not found in database");
        return $this->redirectToRoute('app_prof_login'); // Or handle differently
    }

        $stats = [];
        $chartData = [];

    if ($section === 'home') {
            // Stats for top section
            $stats['activeStaff'] = $em->getRepository(Doctor::class)->count(['status' => 'Active']) +
                                    $em->getRepository(Prof::class)->count(['status' => 'Active']) +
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
        }
if ($section === 'student') {
    $patients = $em->getRepository(Patient::class)->findAll();
    $logger->info('Loaded ' . count($patients) . ' patients from the database');
    $renderData['patients'] = $patients;
}
    $template = match ($section) 
    {
        'home' => 'prof_dashboard/_home.html.twig',
        'student' => 'prof_dashboard/_student.html.twig',
        'cours' => 'prof_dashboard/_cours.html.twig',
        'settings' => 'prof_dashboard/_settings.html.twig',
        default => throw $this->createNotFoundException('Section not found'),
    };

    return $this->render($template, [
        'prof' => $fullProf,
        'patients'=>$patients,
        
            'stats' => $stats,
            'chartData' => $chartData,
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


}
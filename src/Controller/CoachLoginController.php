<?php

namespace App\Controller;

use App\Entity\Coach;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\Session\SessionInterface;
use Symfony\Component\Routing\Annotation\Route;

final class CoachLoginController extends AbstractController
{
    #[Route('/coach/coachLogin', name: 'app_coach_login')]
    public function login(Request $request, EntityManagerInterface $em, SessionInterface $session): Response
    {
        $error = null;

        if ($request->isMethod('POST')) {
            $coachId = $request->request->get('coach_id');
            $password = $request->request->get('password');

            $coach = $em->getRepository(Coach::class)->findOneBy(['coach_id' => $coachId]);

            if ($coach && $coach->getPassword() === $password) {
                $session->set('coach', [
                    'coach_id' => $coach->getCoach_id(),
                    'full_name' => $coach->getFull_name(),
                    // Add other relevant coach data
                ]);
                return $this->redirectToRoute('app_coach_dashboard');
            }

            $error = 'Invalid coach ID or password.';
        }

        return $this->render('coach_login/index.html.twig', [
            'error' => $error,
        ]);
    }

    #[Route('/coach/logout', name: 'app_coach_logout')]
    public function logout(SessionInterface $session): Response
    {
        $session->remove('coach');
        return $this->redirectToRoute('app_coach_login');
    }
}
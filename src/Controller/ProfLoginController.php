<?php

namespace App\Controller;

use App\Entity\Prof;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\Session\SessionInterface;
use Symfony\Component\Routing\Annotation\Route;

final class ProfLoginController extends AbstractController
{
    #[Route('/prof/profLogin', name: 'app_prof_login')]
    public function login(Request $request, EntityManagerInterface $em, SessionInterface $session): Response
    {
        $error = null;
    
        if ($request->isMethod('POST')) {
            $username = $request->request->get('username');
            $password = $request->request->get('password');
    
            $prof = $em->getRepository(Prof::class)->findOneBy(['username' => $username]);
    
            if ($prof && $prof->getPassword() === $password) {
                $session->set('prof', [
                    'prof_id' => $prof->getProf_id(),
                    'username' => $prof->getUsername(),
                    // Add other relevant admin data
                ]);
                return $this->redirectToRoute('app_prof_dashboard');
            }
    
            $error = 'Invalid username or password.';
        }
    
        return $this->render('prof_login/index.html.twig', [
            'error' => $error,
        ]);
    }

    #[Route('/prof/logout', name: 'app_prof_logout')]
    public function logout(SessionInterface $session): Response
    {
        $session->remove('prof');
        return $this->redirectToRoute('app_prof_login');
    }
}
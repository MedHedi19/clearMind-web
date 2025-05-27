<?php

namespace App\Controller;

use App\Entity\Doctor;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\Session\SessionInterface;
use Symfony\Component\Routing\Annotation\Route;

final class DoctorLoginController extends AbstractController
{
        #[Route('/doctor/doctorLogin', name: 'app_doctor_login')]
public function login(Request $request, EntityManagerInterface $em, SessionInterface $session): Response
{
    $error = null;

    if ($request->isMethod('POST')) {
        $doctor_id = $request->request->get('doctor_id');
        $password = $request->request->get('password');

        $doctor = $em->getRepository(Doctor::class)->findOneBy(['doctor_id' => $doctor_id]);

        if ($doctor) {
            if ($doctor->getPassword() === $password) {
                $session->set('doctor', [
                    'doctor_id' => $doctor->getDoctor_id(),
                    'full_name' => $doctor->getFull_name(),
                ]);
                return $this->redirectToRoute('app_doctor_dashboard');
            } else {
                $this->addFlash('error', 'Invalid username or password.');
            }
        } else {
            $this->addFlash('error', 'Invalid username or password.');
        }

        // Redirect back to the login page on error
        return $this->redirectToRoute('app_doctor_login');
    }

    // Render the login page for GET requests
    return $this->render('doctor_login/index.html.twig', [
        'error' => $error,
    ]);
}
#[Route('/doctor/logout', name: 'app_doctor_logout')]
    public function logout(SessionInterface $session): Response
    {
        $session->remove('doctor');
        return $this->redirectToRoute('app_doctor_login');
    }
}
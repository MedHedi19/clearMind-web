<?php

namespace App\Controller;

use App\Entity\Doctor;
use App\Form\DoctorProfileType;
use App\Repository\AppointmentRepository;
use App\Repository\DoctorRepository;
use App\Repository\PatientRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\Session\SessionInterface;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Core\Security;

class DoctorProfileController extends AbstractController
{
    private DoctorRepository $doctorRepository;

    public function __construct(
        DoctorRepository $doctorRepository,
    ) {
        $this->doctorRepository = $doctorRepository;
    }
    #[Route('/doctor/profile', name: 'app_doctor_profile')]
    public function index(Request $request, EntityManagerInterface $em, Security $security,SessionInterface $session): Response
    {
        /** @var Doctor $doctor */
        $user = $security->getUser();
        $doctorId = $session->get('doctor_id');
        $doctor = $this->doctorRepository->find($doctorId);
        if (!$doctor) {
            throw $this->createNotFoundException('Doctor not found');
            //            return $this->redirectToRoute('app_doctor_login');

        }
        $form = $this->createForm(DoctorProfileType::class, $doctor);

        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $em->persist($doctor);
            $em->flush();

            $this->addFlash('success', 'Profile updated successfully.');

            return $this->redirectToRoute('app_doctor_profile');
        }

        return $this->render('doctor_profile/index.html.twig', [
            'form' => $form->createView(),
            'doctor' => $doctor,
        ]);
    }
}

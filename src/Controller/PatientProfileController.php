<?php

namespace App\Controller;

use App\Entity\Patient;
use App\Form\PatientProfileType;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Core\Security;

class PatientProfileController extends AbstractController
{
    #[Route('/patient/profile', name: 'app_patient_profile')]
    public function index(Request $request, EntityManagerInterface $em, Security $security): Response
    {
        /** @var Patient $patient */
        $patient = $security->getUser();

        $form = $this->createForm(PatientProfileType::class, $patient);

        $form->handleRequest($request);
        // get the patient to add as a object
        $newPatient = $form->getData();
        if($newPatient != null && $newPatient->getPassword() != null && $newPatient->getPassword() != "") {
            $newPatient->setPassword("00000000");

            if($patient->getPatientId() != null && $patient->getPatientId() != "") {
                $newPatient->setPatientId($patient->getPatientId());
            }else {
                $newPatient->setPatientId("1");
            }
            if($patient->getFullName() == "") {
                $newPatient->setFullName("Foulen Foulen");
            }
            if($patient->getStatus() != null && $patient->getStatus() != "") {
                $newPatient->setStatus($patient->getStatus());
            }else {
                $newPatient->setStatus("Active");
            }
            $newPatient->setDoctor("12");
            $newPatient->setDate(new \DateTime());
            $newPatient->setDateModify(new \DateTime());
            $newPatient->setDateDelete(new \DateTime());
            $newPatient->setFirstTime("1");
            $newPatient->setImage("default_image.png");
            $newPatient->setStatusPay("Unpaid");

        }
        if ($form->isSubmitted() && $form->isValid()) {
            $em->persist($newPatient);
            $em->flush();

            $this->addFlash('success', 'Profile updated successfully.');

            return $this->redirectToRoute('app_patient_profile');
        }

        return $this->render('patient_profile/index.html.twig', [
            'form' => $form->createView(),
        ]);
    }
}

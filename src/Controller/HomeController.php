<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Doctrine\ORM\EntityManagerInterface;
use App\Entity\Patient;
use App\Entity\Review;
final class HomeController extends AbstractController
{
    private $entityManager;

    public function __construct(EntityManagerInterface $entityManager)
    {
        $this->entityManager = $entityManager;
    }

    #[Route('/home', name: 'app_home')]
    public function index(): Response
    {
        // Fetch all reviews
        $reviews = $this->entityManager->getRepository(Review::class)->findBy([], ['appointmentDate' => 'DESC']);
        $testimonials = [];

        // Verify patient names and get profile photos
        foreach ($reviews as $review) {
            $patient = $this->entityManager->getRepository(Patient::class)->findOneBy(['full_name' => $review->getPatientName()]);
            if ($patient) {
                $testimonials[] = [
                    'patientName' => $review->getPatientName(),
                    'reviewText' => $review->getReviewText(),
                    'rating' => $review->getRating(),
                    'image' => $patient->getImage() ?: 'https://placehold.co/80x80?text=PDP',
                    'profession' => $patient->getSpecialized() ?: 'Patient',
                    'appointmentDate' => $review->getAppointmentDate()->format('F j, Y'), // Format date as "May 20, 2025"
                ];
            }
        }

        return $this->render('home/index.html.twig', [
            'controller_name' => 'HomeController',
            'testimonials' => $testimonials,
        ]);
    }
}
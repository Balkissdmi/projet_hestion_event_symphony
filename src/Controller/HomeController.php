<?php

namespace App\Controller;

use App\Repository\EventRepository;
use App\Repository\ParticipantRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class HomeController extends AbstractController
{
    #[Route('/', name: 'app_root')]
    public function root(): Response
    {
        return $this->redirectToRoute('event_index');
    }

    #[Route('/home', name: 'app_home')]
    public function index(EventRepository $eventRepository, ParticipantRepository $participantRepository): Response
    {
        return $this->render('home/index.html.twig', [
            'eventsCount' => $eventRepository->count([]),
            'participantsCount' => $participantRepository->count([]),
        ]);
    }

    #[Route('/admin/dashboard', name: 'admin_dashboard')]
    public function admin(EventRepository $eventRepository, ParticipantRepository $participantRepository): Response
    {
        return $this->render('admin/dashboard.html.twig', [
            'eventsCount' => $eventRepository->count([]),
            'participantsCount' => $participantRepository->count([]),
            'events' => $eventRepository->findAll(),
        ]);
    }
}

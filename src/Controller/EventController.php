<?php

namespace App\Controller;

use App\Entity\Event;
use App\Entity\Participant;
use App\Form\EventType;
use App\Repository\EventRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\Extension\Core\Type\SubmitType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/event')]
class EventController extends AbstractController
{
    // 1. Afficher et rechercher tous les événements
    #[Route('/', name: 'event_index')]
    public function index(Request $request, EventRepository $eventRepository): Response
    {
        $form = $this->createFormBuilder()
            ->add('critere', TextType::class, [
                'required' => false,
                'label' => false,
                'attr' => [
                    'placeholder' => 'Rechercher par nom ou lieu...',
                ],
            ])
            ->add('Valider', SubmitType::class, [
                'label' => 'Rechercher',
            ])
            ->getForm();
        $form->handleRequest($request);

        $events = $eventRepository->findAll();
        if ($form->isSubmitted()) {
            $data = $form->getData();
            $events = $eventRepository->recherche($data['critere'] ?? '');
        }

        return $this->render('event/index.html.twig', [
            'events' => $events,
            'form' => $form->createView(),
        ]);
    }

    // 2. Ajouter un événement
    #[Route('/add', name: 'event_add')]
    public function add(
        Request $request,
        EntityManagerInterface $entityManager
    ): Response {
        $event = new Event();

        $form = $this->createForm(EventType::class, $event);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            /** @var UploadedFile|null $imageFile */
            $imageFile = $form->get('image')->getData();

            if ($imageFile) {
                $newFilename = uniqid() . '.' . $imageFile->guessExtension();

                $imageFile->move(
                    $this->getParameter('kernel.project_dir') . '/public/uploads/events',
                    $newFilename
                );

                $event->setImage($newFilename);
            }

            $entityManager->persist($event);
            $entityManager->flush();

            $this->addFlash('success', 'Événement ajouté avec succès !');

            return $this->redirectToRoute('event_index');
        }

        return $this->render('event/add.html.twig', [
            'form' => $form->createView(),
        ]);
    }

    // 3. Consulter un événement et ses participants
    #[Route('/{id}', name: 'event_show', requirements: ['id' => '\d+'])]
    public function show(EntityManagerInterface $entityManager, int $id): Response
    {
        $event = $entityManager->getRepository(Event::class)->find($id);
        if (!$event) {
            throw $this->createNotFoundException('Événement introuvable');
        }

        $listParticipants = $entityManager->getRepository(Participant::class)->findBy(['event' => $event]);

        return $this->render('event/show.html.twig', [
            'event' => $event,
            'listParticipants' => $listParticipants,
        ]);
    }

    // 4. Modifier tous les champs d'un événement
    #[Route('/editAll/{id}', name: 'event_editAll', requirements: ['id' => '\d+'])]
    public function editAll(
        Request $request,
        Event $event,
        EntityManagerInterface $entityManager
    ): Response {
        $form = $this->createForm(EventType::class, $event);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            /** @var UploadedFile|null $imageFile */
            $imageFile = $form->get('image')->getData();

            if ($imageFile) {
                $newFilename = uniqid() . '.' . $imageFile->guessExtension();

                $imageFile->move(
                    $this->getParameter('kernel.project_dir') . '/public/uploads/events',
                    $newFilename
                );

                $event->setImage($newFilename);
            }

            $entityManager->flush();

            $this->addFlash('success', 'Événement modifié avec succès !');

            return $this->redirectToRoute('event_index');
        }

        return $this->render('event/edit.html.twig', [
            'form' => $form->createView(),
            'event' => $event,
        ]);
    }

    // 5. Supprimer un événement
    #[Route('/delete/{id}', name: 'event_delete', requirements: ['id' => '\d+'])]
    public function delete(
        Request $request,
        Event $event,
        EntityManagerInterface $entityManager
    ): Response {
        if ($this->isCsrfTokenValid(
            'delete' . $event->getId(),
            $request->request->get('_token')
        )) {
            $participants = $entityManager->getRepository(Participant::class)->findBy(['event' => $event]);
            foreach ($participants as $participant) {
                $entityManager->remove($participant);
            }

            $entityManager->remove($event);
            $entityManager->flush();

            $this->addFlash('success', 'Événement supprimé avec succès !');
        }

        return $this->redirectToRoute('event_index');
    }
}

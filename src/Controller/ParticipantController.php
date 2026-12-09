<?php

namespace App\Controller;

use App\Entity\Participant;
use App\Form\ParticipantType;
use App\Repository\ParticipantRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\Extension\Core\Type\SubmitType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/participant')]
class ParticipantController extends AbstractController
{
    // Afficher et rechercher tous les participants
    #[Route('/', name: 'participant_index', methods: ['GET', 'POST'])]
    public function index(Request $request, ParticipantRepository $repository): Response
    {
        $form = $this->createFormBuilder()
            ->add('critere', TextType::class, [
                'required' => false,
                'label' => false,
                'attr' => [
                    'placeholder' => 'Rechercher par nom, email ou événement...',
                ],
            ])
            ->add('Valider', SubmitType::class, [
                'label' => 'Rechercher',
            ])
            ->getForm();
        $form->handleRequest($request);

        $participants = $repository->findAll();
        if ($form->isSubmitted()) {
            $data = $form->getData();
            $participants = $repository->recherche($data['critere'] ?? '');
        }

        return $this->render('participant/index.html.twig', [
            'participants' => $participants,
            'form' => $form->createView(),
        ]);
    }

    // Ajouter un participant
    #[Route('/add', name: 'participant_add', methods: ['GET', 'POST'])]
    public function add(
        Request $request,
        EntityManagerInterface $entityManager
    ): Response {
        $participant = new Participant();

        $form = $this->createForm(ParticipantType::class, $participant);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->persist($participant);
            $entityManager->flush();

            $this->addFlash('success', 'Participant ajouté avec succès !');

            return $this->redirectToRoute('participant_index');
        }

        return $this->render('participant/add.html.twig', [
            'form' => $form->createView(),
        ]);
    }

    // Afficher les détails d'un participant
    #[Route('/show/{id}', name: 'participant_show', methods: ['GET'], requirements: ['id' => '\d+'])]
    public function show(
        int $id,
        ParticipantRepository $participantRepository
    ): Response {
        $participant = $participantRepository->find($id);

        if (!$participant) {
            throw $this->createNotFoundException('Participant introuvable');
        }

        return $this->render('participant/show.html.twig', [
            'participant' => $participant,
        ]);
    }

    // Modifier un participant
    #[Route('/edit/{id}', name: 'participant_edit', methods: ['GET', 'POST'], requirements: ['id' => '\d+'])]
    public function edit(
        Request $request,
        Participant $participant,
        EntityManagerInterface $entityManager
    ): Response {
        $form = $this->createForm(ParticipantType::class, $participant);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->flush();

            $this->addFlash('success', 'Participant modifié avec succès !');

            return $this->redirectToRoute('participant_index');
        }

        return $this->render('participant/edit.html.twig', [
            'form' => $form->createView(),
            'participant' => $participant,
        ]);
    }

    // Supprimer un participant
    #[Route('/delete/{id}', name: 'participant_delete', methods: ['POST'], requirements: ['id' => '\d+'])]
    public function delete(
        Request $request,
        Participant $participant,
        EntityManagerInterface $entityManager
    ): Response {
        if ($this->isCsrfTokenValid(
            'delete' . $participant->getId(),
            $request->request->get('_token')
        )) {
            $entityManager->remove($participant);
            $entityManager->flush();

            $this->addFlash('success', 'Participant supprimé avec succès !');
        }

        return $this->redirectToRoute('participant_index');
    }
}

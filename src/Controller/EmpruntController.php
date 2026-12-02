<?php

namespace App\Controller;

use App\Entity\Emprunt;
use App\Entity\Livre;
use App\Repository\EmpruntRepository;
use App\Repository\ReservationRepository;
use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_AGENT')]
#[Route('/emprunt')]
class EmpruntController extends AbstractController
{
    #[Route('', name: 'app_emprunt_index', methods: ['GET'])]
    public function index(EmpruntRepository $empruntRepository, Request $request): Response
    {
        $nonRetournes = $request->query->getBoolean('nonRetournes');

        return $this->render('emprunt/index.html.twig', [
            'emprunts' => $nonRetournes ? $empruntRepository->findNonRetournes() : $empruntRepository->findAllWithDetails(),
            'nonRetournes' => $nonRetournes,
        ]);
    }

    #[Route('/new', name: 'app_emprunt_new', methods: ['GET', 'POST'])]
    public function new(Request $request, UserRepository $userRepository, \App\Repository\LivreRepository $livreRepository, ReservationRepository $reservationRepository, EntityManagerInterface $entityManager): Response
    {
        $users = $userRepository->findBy([], ['nom' => 'ASC']);
        $livres = $livreRepository->findBy([], ['titre' => 'ASC']);

        if ($request->isMethod('POST')) {
            $user = $userRepository->find($request->request->get('utilisateur'));
            $livre = $livreRepository->find($request->request->get('livre'));

            if (!$user || !$livre) {
                $this->addFlash('error', 'Utilisateur ou livre invalide.');
            } else {
                $activeReservation = $reservationRepository->findActiveForLivre($livre);
                if (!$activeReservation) {
                    $this->addFlash('error', 'Ce livre ne peut pas être emprunté car il n’est pas réservé.');
                } elseif ($activeReservation->getUtilisateur()?->getId() !== $user->getId()) {
                    $this->addFlash('error', 'Ce livre est réservé par un autre utilisateur.');
                } else {
                    $emprunt = new Emprunt();
                    $emprunt->setUtilisateur($user);
                    $emprunt->setLivre($livre);
                    $activeReservation->setDateEmprunt(new \DateTime());
                    $entityManager->persist($emprunt);
                    $entityManager->flush();
                    $this->addFlash('success', 'Emprunt enregistré.');

                    return $this->redirectToRoute('app_emprunt_index');
                }
            }
        }

        return $this->render('emprunt/new.html.twig', [
            'users' => $users,
            'livres' => $livres,
        ]);
    }

    #[Route('/{id}/retour', name: 'app_emprunt_retour', methods: ['POST'])]
    public function retour(Request $request, Emprunt $emprunt, EntityManagerInterface $entityManager): Response
    {
        if ($this->isCsrfTokenValid('retour'.$emprunt->getId(), $request->request->get('_token'))) {
            if (!$emprunt->isRetourne()) {
                $emprunt->setDateRetour(new \DateTime());
                $entityManager->flush();
                $this->addFlash('success', 'Retour enregistré.');
            }
        }

        return $this->redirectToRoute('app_emprunt_index');
    }
}

<?php

namespace App\Controller;

use App\Entity\Reservation;
use App\Repository\LivreRepository;
use App\Repository\ReservationRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/reservation')]
class ReservationController extends AbstractController
{
    #[IsGranted('ROLE_ETUDIANT')]
    #[Route('/livre/{id}', name: 'app_reservation_reserver', methods: ['POST'])]
    public function reserver(Request $request, int $id, LivreRepository $livreRepository, ReservationRepository $reservationRepository, EntityManagerInterface $entityManager): Response
    {
        $livre = $livreRepository->find($id);
        if (!$livre) {
            throw $this->createNotFoundException();
        }

        if (!$this->isCsrfTokenValid('reserver'.$livre->getId(), $request->request->get('_token'))) {
            return $this->redirectToRoute('app_livre_index');
        }

        $user = $this->getUser();
        $active = $reservationRepository->findActiveForLivre($livre);
        if ($active) {
            $this->addFlash('error', 'Ce livre est déjà réservé.');
        } elseif ($reservationRepository->findActiveForLivreAndUser($livre, $user)) {
            $this->addFlash('error', 'Vous avez déjà réservé ce livre.');
        } else {
            $reservation = new Reservation();
            $reservation->setLivre($livre);
            $reservation->setUtilisateur($user);
            $entityManager->persist($reservation);
            $entityManager->flush();
            $this->addFlash('success', 'Livre réservé. L’emprunt doit être effectué sous 24h.');
        }

        return $this->redirectToRoute('app_livre_index');
    }
}

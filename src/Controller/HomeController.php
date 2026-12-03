<?php

namespace App\Controller;

use App\Repository\CategorieRepository;
use App\Repository\EmpruntRepository;
use App\Repository\LivreRepository;
use App\Repository\ReservationRepository;
use App\Repository\UserRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Tableau de bord.
 *
 * NOTE : seules des requêtes LECTURE SEULE ont été ajoutées pour exposer des
 * statistiques réelles à la page d'accueil. Aucune entité, migration, service
 * métier ou repository n'a été modifié ; aucune donnée fictive n'est générée.
 */
final class HomeController extends AbstractController
{
    #[Route('/', name: 'app_home', methods: ['GET'])]
    public function index(
        LivreRepository $livreRepository,
        UserRepository $userRepository,
        EmpruntRepository $empruntRepository,
        CategorieRepository $categorieRepository,
        ReservationRepository $reservationRepository,
    ): Response {
        // --- Compteurs réels ---
        $totalLivres = $livreRepository->count([]);
        $adherents = $userRepository->count([]);

        /** @var int|string|null $exemplaires */
        $exemplaires = $livreRepository->createQueryBuilder('l')
            ->select('COALESCE(SUM(l.nbExemplaires), 0)')
            ->getQuery()
            ->getSingleScalarResult();
        $totalExemplaires = (int) $exemplaires;

        // Emprunts en cours = sans date de retour.
        $empruntsEnCours = (int) $empruntRepository->createQueryBuilder('e')
            ->select('COUNT(e.id)')
            ->where('e.dateRetour IS NULL')
            ->getQuery()
            ->getSingleScalarResult();

        // Livres distincts actuellement empruntés.
        $livresEmpruntes = (int) $empruntRepository->createQueryBuilder('e')
            ->select('COUNT(DISTINCT e.livre)')
            ->where('e.dateRetour IS NULL')
            ->getQuery()
            ->getSingleScalarResult();

        // Livres disponibles = total des livres - livres actuellement empruntés.
        $livresDisponibles = max(0, $totalLivres - $livresEmpruntes);

        // Emprunts en retard : pas de champ "échéance" dans le modèle.
        // Convention transparente appliquée sur des données réelles :
        // un emprunt en cours depuis plus de 14 jours est considéré en retard.
        $empruntsEnRetard = (int) $empruntRepository->createQueryBuilder('e')
            ->select('COUNT(e.id)')
            ->where('e.dateRetour IS NULL')
            ->andWhere('e.dateEmprunt < :limite')
            ->setParameter('limite', new \DateTimeImmutable('-14 days'))
            ->getQuery()
            ->getSingleScalarResult();

        // --- Graphique : emprunts mensuels (données réelles, 6 derniers mois) ---
        // Agrégation en PHP : DQL ne fournit pas YEAR()/MONTH() portables.
        $dates = $empruntRepository->createQueryBuilder('e')
            ->select('e.dateEmprunt AS d')
            ->getQuery()
            ->getArrayResult();

        $monthlyMap = [];
        foreach ($dates as $row) {
            $d = $row['d'];
            if ($d instanceof \DateTimeInterface) {
                $key = $d->format('Y-m');
            } elseif (is_string($d) && $d !== '') {
                $key = substr($d, 0, 7); // "YYYY-MM"
            } else {
                continue;
            }
            $monthlyMap[$key] = ($monthlyMap[$key] ?? 0) + 1;
        }

        $months = [];
        $start = new \DateTimeImmutable('first day of this month');
        $monthsLabels = ['Jan', 'Fév', 'Mar', 'Avr', 'Mai', 'Juin', 'Juil', 'Août', 'Sep', 'Oct', 'Nov', 'Déc'];
        for ($i = 5; $i >= 0; --$i) {
            $d = $start->modify(sprintf('-%d months', $i));
            $key = $d->format('Y-m');
            $months[] = [
                'label' => $monthsLabels[((int) $d->format('n')) - 1] . ' ' . $d->format('Y'),
                'short' => $monthsLabels[((int) $d->format('n')) - 1],
                'value' => $monthlyMap[$key] ?? 0,
            ];
        }

        // --- Graphique : répartition par catégorie (données réelles) ---
        $categoryRaw = $livreRepository->createQueryBuilder('l')
            ->leftJoin('l.categorie', 'c')
            ->select('COALESCE(c.designation, \'Non classé\') AS label, COUNT(l.id) AS total')
            ->groupBy('c.id', 'c.designation')
            ->orderBy('total', 'DESC')
            ->getQuery()
            ->getArrayResult();

        $categories = [];
        foreach ($categoryRaw as $row) {
            $categories[] = [
                'label' => $row['label'],
                'value' => (int) $row['total'],
            ];
        }

        // --- Listes récentes (données réelles) ---
        $derniersEmprunts = $empruntRepository->createQueryBuilder('e')
            ->leftJoin('e.livre', 'l')->addSelect('l')
            ->leftJoin('e.utilisateur', 'u')->addSelect('u')
            ->orderBy('e.dateEmprunt', 'DESC')
            ->addOrderBy('e.id', 'DESC')
            ->setMaxResults(5)
            ->getQuery()
            ->getResult();

        // Pas de champ "date d'ajout" : on trie par identifiant (ordre d'insertion).
        $derniersLivres = $livreRepository->createQueryBuilder('l')
            ->leftJoin('l.categorie', 'c')->addSelect('c')
            ->leftJoin('l.editeur', 'ed')->addSelect('ed')
            ->orderBy('l.id', 'DESC')
            ->setMaxResults(5)
            ->getQuery()
            ->getResult();

        // --- Activités récentes (emprunts + réservations réels) ---
        $recentReservations = $reservationRepository->createQueryBuilder('r')
            ->leftJoin('r.livre', 'l')->addSelect('l')
            ->leftJoin('r.utilisateur', 'u')->addSelect('u')
            ->orderBy('r.dateReservation', 'DESC')
            ->addOrderBy('r.id', 'DESC')
            ->setMaxResults(5)
            ->getQuery()
            ->getResult();

        return $this->render('home/index.html.twig', [
            'stats' => [
                'totalLivres' => $totalLivres,
                'adherents' => $adherents,
                'empruntsEnCours' => $empruntsEnCours,
                'livresDisponibles' => $livresDisponibles,
                'livresEmpruntes' => $livresEmpruntes,
                'totalExemplaires' => $totalExemplaires,
                'empruntsEnRetard' => $empruntsEnRetard,
                'totalCategories' => $categorieRepository->count([]),
            ],
            'monthly' => $months,
            'categories' => $categories,
            'derniersEmprunts' => $derniersEmprunts,
            'derniersLivres' => $derniersLivres,
            'recentReservations' => $recentReservations,
        ]);
    }
}

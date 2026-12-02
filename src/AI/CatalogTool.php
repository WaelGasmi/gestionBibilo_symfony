<?php

namespace App\AI;

use App\Repository\AuteurRepository;
use App\Repository\CategorieRepository;
use App\Repository\EditeurRepository;
use App\Repository\LivreRepository;
use Symfony\AI\Agent\Toolbox\Attribute\AsTool;

#[AsTool(
    name: 'catalogue_statistiques',
    description: 'Retourne les statistiques globales du catalogue : nombres de livres, catégories, éditeurs, auteurs, exemplaires et prix moyen.'
)]
#[AsTool(
    name: 'catalogue_repartition_categories',
    description: 'Retourne la répartition du nombre de livres par catégorie.',
    method: 'repartitionParCategorie'
)]
#[AsTool(
    name: 'catalogue_editeurs_plus_representes',
    description: 'Retourne les éditeurs les plus représentés, avec le nombre de livres.',
    method: 'editeursLesPlusRepresentes'
)]
#[AsTool(
    name: 'catalogue_categories_peu_couvertes',
    description: 'Retourne les catégories peu couvertes ou sans livre, selon un seuil.',
    method: 'categoriesPeuCouvertes'
)]
#[AsTool(
    name: 'catalogue_auteurs_plus_representes',
    description: 'Retourne les auteurs les plus représentés dans le catalogue, avec le nombre de livres.',
    method: 'auteursLesPlusRepresentes'
)]
final class CatalogTool
{
    public function __construct(
        private LivreRepository $livreRepository,
        private CategorieRepository $categorieRepository,
        private EditeurRepository $editeurRepository,
        private AuteurRepository $auteurRepository,
    ) {
    }

    public function __invoke(): array
    {
        return $this->statistiques();
    }

    public function statistiques(): array
    {
        return [
            'livres' => $this->livreRepository->count(),
            'categories' => $this->categorieRepository->count(),
            'editeurs' => $this->editeurRepository->count(),
            'auteurs' => $this->auteurRepository->count(),
            'exemplaires' => (int) $this->livreRepository->createQueryBuilder('l')
                ->select('COALESCE(SUM(l.nbExemplaires), 0)')
                ->getQuery()
                ->getSingleScalarResult(),
            'prix_moyen' => round((float) $this->livreRepository->createQueryBuilder('l')
                ->select('COALESCE(AVG(l.prix), 0)')
                ->getQuery()
                ->getSingleScalarResult(), 2),
        ];
    }

    public function repartitionParCategorie(): array
    {
        return $this->categorieRepository->createQueryBuilder('c')
            ->select('c.designation AS categorie', 'COUNT(l.id) AS nombre_livres')
            ->leftJoin('c.livres', 'l')
            ->groupBy('c.id')
            ->addGroupBy('c.designation')
            ->orderBy('nombre_livres', 'DESC')
            ->getQuery()
            ->getArrayResult();
    }

    /**
     * @param int $limit Nombre maximum d'éditeurs à retourner
     */
    public function editeursLesPlusRepresentes(int $limit = 5): array
    {
        return $this->editeurRepository->createQueryBuilder('e')
            ->select('e.nom AS editeur', 'COUNT(l.id) AS nombre_livres')
            ->leftJoin('e.livres', 'l')
            ->groupBy('e.id')
            ->addGroupBy('e.nom')
            ->orderBy('nombre_livres', 'DESC')
            ->setMaxResults(max(1, $limit))
            ->getQuery()
            ->getArrayResult();
    }

    /**
     * @param int $seuil Catégorie considérée peu couverte si nombre_livres <= seuil
     */
    public function categoriesPeuCouvertes(int $seuil = 2): array
    {
        return $this->categorieRepository->createQueryBuilder('c')
            ->select('c.designation AS categorie', 'COUNT(l.id) AS nombre_livres')
            ->leftJoin('c.livres', 'l')
            ->groupBy('c.id')
            ->addGroupBy('c.designation')
            ->having('COUNT(l.id) <= :seuil')
            ->setParameter('seuil', max(0, $seuil))
            ->orderBy('nombre_livres', 'ASC')
            ->addOrderBy('c.designation', 'ASC')
            ->getQuery()
            ->getArrayResult();
    }

    /**
     * @param int $limit Nombre maximum d'auteurs à retourner
     */
    public function auteursLesPlusRepresentes(int $limit = 5): array
    {
        return $this->auteurRepository->createQueryBuilder('a')
            ->select('a.prenom AS prenom', 'a.nom AS nom', 'COUNT(l.id) AS nombre_livres')
            ->leftJoin('a.livres', 'l')
            ->groupBy('a.id')
            ->addGroupBy('a.prenom')
            ->addGroupBy('a.nom')
            ->orderBy('nombre_livres', 'DESC')
            ->addOrderBy('a.nom', 'ASC')
            ->setMaxResults(max(1, $limit))
            ->getQuery()
            ->getArrayResult();
    }
}

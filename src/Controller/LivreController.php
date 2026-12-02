<?php

namespace App\Controller;

use App\Entity\Livre;
use App\Form\LivreType;
use App\Repository\AuteurRepository;
use App\Repository\CategorieRepository;
use App\Repository\EditeurRepository;
use App\Repository\LivreRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/livre')]
final class LivreController extends AbstractController
{
    #[Route(name: 'app_livre_index', methods: ['GET'])]
    public function index(Request $request, LivreRepository $livreRepository, CategorieRepository $categorieRepository, AuteurRepository $auteurRepository, EditeurRepository $editeurRepository): Response
    {
        $categorieId = $request->query->get('categorie');
        $auteurId = $request->query->get('auteur');
        $editeurId = $request->query->get('editeur');
        $q = trim((string) $request->query->get('q', ''));

        $qb = $livreRepository->createQueryBuilder('l')
            ->leftJoin('l.categorie', 'c')->addSelect('c')
            ->leftJoin('l.editeur', 'e')->addSelect('e')
            ->leftJoin('l.auteurs', 'a')->addSelect('a')
            ->orderBy('l.titre', 'ASC');

        if ($categorieId) {
            $qb->andWhere('c.id = :categorieId')->setParameter('categorieId', $categorieId);
        }
        if ($auteurId) {
            $qb->andWhere('a.id = :auteurId')->setParameter('auteurId', $auteurId);
        }
        if ($editeurId) {
            $qb->andWhere('e.id = :editeurId')->setParameter('editeurId', $editeurId);
        }
        if ($q !== '') {
            $qb->andWhere('LOWER(l.titre) LIKE :q OR LOWER(l.isbn) LIKE :q')->setParameter('q', '%'.mb_strtolower($q).'%');
        }

        return $this->render('livre/index.html.twig', [
            'livres' => $qb->getQuery()->getResult(),
            'categories' => $categorieRepository->findBy([], ['designation' => 'ASC']),
            'auteurs' => $auteurRepository->findBy([], ['nom' => 'ASC']),
            'editeurs' => $editeurRepository->findBy([], ['nom' => 'ASC']),
            'filters' => ['categorie' => $categorieId, 'auteur' => $auteurId, 'editeur' => $editeurId, 'q' => $q],
        ]);
    }

    #[IsGranted('ROLE_AGENT')]
    #[Route('/new', name: 'app_livre_new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $entityManager): Response
    {
        $livre = new Livre();
        $form = $this->createForm(LivreType::class, $livre);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->persist($livre);
            $entityManager->flush();

            return $this->redirectToRoute('app_livre_index', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('livre/new.html.twig', [
            'livre' => $livre,
            'form' => $form,
        ]);
    }

    #[Route('/{id}', name: 'app_livre_show', methods: ['GET'])]
    public function show(Livre $livre): Response
    {
        return $this->render('livre/show.html.twig', [
            'livre' => $livre,
        ]);
    }

    #[IsGranted('ROLE_AGENT')]
    #[Route('/{id}/edit', name: 'app_livre_edit', methods: ['GET', 'POST'])]
    public function edit(Request $request, Livre $livre, EntityManagerInterface $entityManager): Response
    {
        $form = $this->createForm(LivreType::class, $livre);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->flush();

            return $this->redirectToRoute('app_livre_index', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('livre/edit.html.twig', [
            'livre' => $livre,
            'form' => $form,
        ]);
    }

    #[IsGranted('ROLE_AGENT')]
    #[Route('/{id}', name: 'app_livre_delete', methods: ['POST'])]
    public function delete(Request $request, Livre $livre, EntityManagerInterface $entityManager): Response
    {
        if ($this->isCsrfTokenValid('delete'.$livre->getId(), $request->getPayload()->getString('_token'))) {
            $entityManager->remove($livre);
            $entityManager->flush();
        }

        return $this->redirectToRoute('app_livre_index', [], Response::HTTP_SEE_OTHER);
    }
}

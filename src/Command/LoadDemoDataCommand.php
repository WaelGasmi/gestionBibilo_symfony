<?php

namespace App\Command;

use App\Entity\Auteur;
use App\Entity\Categorie;
use App\Entity\Editeur;
use App\Entity\Emprunt;
use App\Entity\Livre;
use App\Entity\Reservation;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

/**
 * Ajoute un jeu de données de démonstration riche à la base existante.
 *
 * La commande est idempotente : elle ne recrée pas les catégories, éditeurs,
 * auteurs, livres, comptes et emprunts déjà présents. Elle peut donc être
 * relancée sans dupliquer les données.
 */
#[AsCommand(
    name: 'app:demo-data:load',
    description: 'Ajoute des exemples supplémentaires (livres, auteurs, catégories, emprunts...) à la base.',
)]
class LoadDemoDataCommand extends Command
{
    private const DEFAULT_PASSWORD = 'demo1234';

    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly UserPasswordHasherInterface $passwordHasher,
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $added = [
            'categories' => 0,
            'editeurs' => 0,
            'auteurs' => 0,
            'livres' => 0,
            'utilisateurs' => 0,
            'emprunts' => 0,
            'reservations' => 0,
        ];

        // ---------- Catégories ----------
        $categoriesData = [
            'Roman' => 'Fictions littéraires et romans.',
            'Essai' => 'Réflexions, analyses et essais.',
            'Sciences' => 'Ouvrages scientifiques et techniques.',
            'Histoire' => 'Ouvrages historiques et biographiques.',
            'Policier' => 'Romans policiers et thrillers.',
            'Poésie' => 'Recueils poétiques et œuvres en vers.',
            'Informatique' => 'Programmation, réseaux et culture numérique.',
            'Jeunesse' => 'Albums, contes et romans pour la jeunesse.',
            'Philosophie' => 'Pensée, éthique et grands textes philosophiques.',
            'Économie' => 'Économie, management et sciences sociales.',
        ];
        $categories = [];
        foreach ($categoriesData as $designation => $description) {
            $categorie = $this->entityManager->getRepository(Categorie::class)->findOneBy(['designation' => $designation]);
            if (!$categorie) {
                $categorie = (new Categorie())->setDesignation($designation)->setDescription($description);
                $this->entityManager->persist($categorie);
                ++$added['categories'];
            }
            $categories[$designation] = $categorie;
        }
        foreach ($this->entityManager->getRepository(Categorie::class)->findAll() as $categorie) {
            $categories[$categorie->getDesignation()] = $categorie;
        }
        $this->entityManager->flush();

        // ---------- Éditeurs ----------
        $editeursData = [
            'Actes Sud' => ['France', '18 rue de la République, Arles', '04 90 49 86 91'],
            'Flammarion' => ['France', '87 quai Panhard-et-Levassor, Paris', '01 40 51 31 00'],
            'Hachette' => ['France', '58 rue Jean Bleuzen, Vanves', '01 43 92 30 00'],
            'Albin Michel' => ['France', '22 rue Huyghens, Paris', '01 42 79 10 00'],
            'Minuit' => ['France', '7 rue Bernard-Palissy, Paris', '01 44 39 39 60'],
            'Points' => ['France', '25 boulevard Romain-Rolland, Paris', '01 41 48 14 00'],
            'Dargaud' => ['Belgique', '15 avenue Paul-Henri Spaak, Bruxelles', '+32 2 555 01 11'],
            'Casterman' => ['Belgique', '28 rue des Sables, Bruxelles', '+32 2 210 08 11'],
            'Eyrolles' => ['France', '61 boulevard Saint-Germain, Paris', '01 44 41 26 00'],
            'Pocket' => ['France', '12 avenue d’Italie, Paris', '01 40 51 31 00'],
        ];
        $editeurs = [];
        foreach ($editeursData as $nom => [$pays, $adresse, $telephone]) {
            $editeur = $this->entityManager->getRepository(Editeur::class)->findOneBy(['nom' => $nom]);
            if (!$editeur) {
                $editeur = (new Editeur())->setNom($nom)->setPays($pays)->setAdresse($adresse)->setTelephone($telephone);
                $this->entityManager->persist($editeur);
                ++$added['editeurs'];
            }
            $editeurs[$nom] = $editeur;
        }
        foreach ($this->entityManager->getRepository(Editeur::class)->findAll() as $editeur) {
            $editeurs[$editeur->getNom()] = $editeur;
        }
        $this->entityManager->flush();

        // ---------- Auteurs ----------
        $auteursData = [
            'Antoine' => ['de Saint-Exupéry', 'Écrivain et aviateur français, auteur du Petit Prince et de romans sur l’aviation.'],
            'Albert' => ['Camus', 'Écrivain, philosophe et journaliste français, figure de l’absurde et de la révolte.'],
            'Marguerite' => ['Yourcenar', 'Première femme élue à l’Académie française, autrice de Mémoires d’Hadrien.'],
            'J.R.R.' => ['Tolkien', 'Philologue et écrivain britannique, créateur de la Terre du Milieu.'],
            'Agatha' => ['Christie', 'Reine du crime, ses romans policiers ont marqué le XXe siècle.'],
            'Italo' => ['Calvino', 'Écrivain italien mêlant fantastique, fable et expérimentation littéraire.'],
            'Tahar' => ['Ben Jelloun', 'Poète et romancier franco-marocain, lauréat du prix Goncourt.'],
            'Leïla' => ['Slimani', 'Journaliste et romancière franco-marocaine, autrice de Chanson douce.'],
            'Yuval Noah' => ['Harari', 'Historien israélien, auteur d’essais sur l’histoire de l’humanité.'],
            'Julia' => ['Cameron', 'Autrice et professeure américaine, figure de la créativité artistique.'],
            'Franck' => ['Thilliez', 'Romancier français spécialiste du thriller et du roman policier.'],
            'Ken' => ['Follett', 'Écrivain britannique de romans historiques et d’espionnage.'],
            'Cédric' => ['Villani', 'Mathématicien et homme politique français, médaille Fields 2010.'],
            'David' => ['Goossens', 'Développeur et formateur, auteur d’ouvrages sur PHP et Symfony.'],
            'Roland' => ['Barthes', 'Sémiologue et critique littéraire français.'],
            'Mary' => ['Shelley', 'Autrice britannique de Frankenstein et pionnière du roman gothique.'],
            'Gabriel' => ['García Márquez', 'Écrivain colombien, prix Nobel de littérature, maître du réalisme magique.'],
            'René' => ['Goscinny', 'Scénariste français, créateur d’Astérix et du Petit Nicolas.'],
            'Hergé' => ['', 'Auteur belge de bande dessinée, créateur des aventures de Tintin.'],
            'Thomas' => ['Piketty', 'Économiste français, spécialiste des inégalités et de la répartition des richesses.'],
            'Umberto' => ['Eco', 'Écrivain, sémiologue et philosophe italien, auteur du Nom de la rose.'],
            'Guy' => ['de Maupassant', 'Écrivain français, maître de la nouvelle et du roman réaliste.'],
            'Nicolas' => ['Bouvier', 'Écrivain et voyageur suisse, auteur de L’Usage du monde.'],
            'Stephen' => ['Hawking', 'Physicien théoricien britannique, figure de la cosmologie moderne.'],
            'Carl' => ['Honoré', 'Journaliste et écrivain canadien, penseur du mouvement slow.'],
            'Mona' => ['Chollet', 'Journaliste et autrice française, essayiste féministe.'],
        ];
        $auteurs = [];
        foreach ($auteursData as $prenom => [$nom, $biographie]) {
            $auteur = $this->entityManager->getRepository(Auteur::class)->findOneBy(['prenom' => $prenom, 'nom' => $nom]);
            if (!$auteur) {
                $auteur = (new Auteur())->setPrenom($prenom)->setNom($nom)->setBiographie($biographie);
                $this->entityManager->persist($auteur);
                ++$added['auteurs'];
            }
            $auteurs[trim($prenom.' '.$nom)] = $auteur;
        }
        foreach ($this->entityManager->getRepository(Auteur::class)->findAll() as $auteur) {
            $auteurs[trim($auteur->getPrenom().' '.$auteur->getNom())] = $auteur;
        }
        $this->entityManager->flush();

        // Auteurs déjà présents, réutilisés pour les nouveaux ouvrages.
        $existingAuteurs = [];
        foreach ($this->entityManager->getRepository(Auteur::class)->findAll() as $auteur) {
            $existingAuteurs[trim($auteur->getPrenom().' '.$auteur->getNom())] = $auteur;
        }

        // ---------- Livres ----------
        // [titre, pages, date d'édition, exemplaires, prix, isbn, catégorie, éditeur, auteurs]
        $livresData = [
            ['Le Petit Prince', 96, '1999-05-01', 6, 12.90, '978-2-07-061275-7', 'Jeunesse', 'Actes Sud', ['Antoine de Saint-Exupéry']],
            ['L’Étranger', 184, '2000-03-01', 4, 8.40, '978-2-07-036002-0', 'Roman', 'Actes Sud', ['Albert Camus']],
            ['Mémoires d’Hadrien', 368, '2014-01-15', 3, 10.20, '978-2-07-041239-5', 'Histoire', 'Actes Sud', ['Marguerite Yourcenar']],
            ['Le Hobbit', 320, '2012-09-19', 5, 13.50, '978-2-07-064811-4', 'Jeunesse', 'Hachette', ['J.R.R. Tolkien']],
            ['Le Seigneur des anneaux', 1216, '2016-10-05', 3, 29.90, '978-2-07-269367-9', 'Roman', 'Hachette', ['J.R.R. Tolkien']],
            ['Dix petits nègres', 256, '2002-04-10', 4, 7.60, '978-2-7433-0536-6', 'Policier', 'Pocket', ['Agatha Christie']],
            ['Meurtre sur le Nil', 320, '2005-06-08', 3, 8.90, '978-2-253-00884-3', 'Policier', 'Pocket', ['Agatha Christie']],
            ['Le Baron rampant', 288, '2018-02-07', 2, 9.90, '978-2-07-273744-8', 'Roman', 'Flammarion', ['Italo Calvino']],
            ['Les Villes invisibles', 208, '2019-03-13', 3, 8.30, '978-2-07-274094-4', 'Roman', 'Flammarion', ['Italo Calvino']],
            ['L’Enfant de sable', 240, '2017-05-24', 3, 9.20, '978-2-02-033111-6', 'Roman', 'Le Seuil', ['Tahar Ben Jelloun']],
            ['Chanson douce', 240, '2016-08-18', 5, 19.00, '978-2-07-284160-8', 'Roman', 'Actes Sud', ['Leïla Slimani']],
            ['Sapiens : Une brève histoire de l’humanité', 512, '2015-09-02', 4, 23.90, '978-2-226-25712-7', 'Histoire', 'Albin Michel', ['Yuval Noah Harari']],
            ['Homo Deus : Une brève histoire de l’avenir', 464, '2017-09-06', 3, 22.50, '978-2-226-39357-4', 'Essai', 'Albin Michel', ['Yuval Noah Harari']],
            ['Libérez votre créativité', 320, '2019-01-09', 2, 18.90, '978-2-226-31812-4', 'Essai', 'Albin Michel', ['Julia Cameron']],
            ['Puzzle', 432, '2013-02-06', 4, 8.60, '978-2-266-24512-2', 'Policier', 'Pocket', ['Franck Thilliez']],
            ['La Chambre des morts', 384, '2011-05-04', 3, 8.10, '978-2-266-20534-2', 'Policier', 'Pocket', ['Franck Thilliez']],
            ['Les Piliers de la Terre', 1056, '2019-11-06', 2, 12.90, '978-2-221-24657-3', 'Histoire', 'Albin Michel', ['Ken Follett']],
            ['Un monde sans fin', 1280, '2020-03-04', 2, 13.90, '978-2-221-24712-9', 'Histoire', 'Albin Michel', ['Ken Follett']],
            ['Le Théorème du parapluie', 320, '2020-09-16', 3, 20.90, '978-2-410-02052-8', 'Sciences', 'Flammarion', ['Cédric Villani']],
            ['Symfony : Développez des applications web avec Symfony', 480, '2022-04-06', 4, 39.90, '978-2-212-67600-5', 'Informatique', 'Eyrolles', ['David Goossens']],
            ['PHP 8 : Maîtrisez la programmation web', 560, '2023-01-11', 3, 42.00, '978-2-212-67618-0', 'Informatique', 'Eyrolles', ['David Goossens']],
            ['Fragments d’un discours amoureux', 288, '2017-04-06', 2, 9.20, '978-2-02-031021-0', 'Philosophie', 'Le Seuil', ['Roland Barthes']],
            ['Le Mythe de Sisyphe', 192, '2019-02-14', 3, 7.90, '978-2-07-032288-2', 'Philosophie', 'Actes Sud', ['Albert Camus']],
            ['Frankenstein', 352, '2020-10-07', 4, 9.90, '978-2-253-00246-9', 'Roman', 'Pocket', ['Mary Shelley']],
            ['L’Usage du monde', 384, '2018-06-13', 2, 11.50, '978-2-07-041246-3', 'Poésie', 'Actes Sud', ['Nicolas Bouvier']],
            ['Astérix le Gaulois', 48, '2021-05-19', 6, 9.99, '978-2-01-210155-1', 'Jeunesse', 'Hachette', ['René Goscinny']],
            ['Tintin au Tibet', 64, '2019-09-11', 5, 12.50, '978-2-203-01101-4', 'Jeunesse', 'Casterman', ['Hergé']],
            ['Le Capital au XXIe siècle', 976, '2013-09-04', 2, 25.00, '978-2-02-108228-9', 'Économie', 'Le Seuil', ['Thomas Piketty']],
            ['L’Anomalie', 336, '2020-08-19', 4, 21.00, '978-2-07-289467-6', 'Roman', 'Actes Sud', ['Leïla Slimani']],
            ['Réinventer l’amour', 272, '2022-02-02', 3, 18.50, '978-2-226-46565-5', 'Essai', 'Albin Michel', ['Mona Chollet']],
            ['Méditations métaphysiques', 224, '2016-11-09', 2, 8.40, '978-2-13-073240-7', 'Philosophie', 'Minuit', ['Roland Barthes']],
            ['Le Nom de la rose', 640, '2015-04-01', 3, 10.90, '978-2-253-00620-6', 'Policier', 'Pocket', ['Umberto Eco']],
            ['Bel-Ami', 416, '2018-01-10', 4, 7.20, '978-2-07-036021-8', 'Roman', 'Flammarion', ['Guy de Maupassant']],
            ['La Peste', 336, '2019-03-06', 3, 9.40, '978-2-07-036042-3', 'Roman', 'Actes Sud', ['Albert Camus']],
            ['Une brève histoire du temps', 256, '2017-10-04', 2, 10.90, '978-2-08-135221-1', 'Sciences', 'Flammarion', ['Stephen Hawking']],
            ['Éloge de la lenteur', 224, '2021-06-02', 3, 17.00, '978-2-410-02271-3', 'Essai', 'Flammarion', ['Carl Honoré']],
            ['Cent ans de solitude', 432, '2018-08-22', 3, 10.50, '978-2-02-023908-5', 'Roman', 'Le Seuil', ['Gabriel García Márquez']],
        ];

        $livreRepository = $this->entityManager->getRepository(Livre::class);
        $livres = [];
        foreach ($livresData as [$titre, $pages, $dateEdition, $exemplaires, $prix, $isbn, $categorieNom, $editeurNom, $auteurNoms]) {
            $livre = $livreRepository->findOneBy(['isbn' => $isbn]);
            if ($livre) {
                $livres[$titre] = $livre;
                continue;
            }

            $livre = (new Livre())
                ->setTitre($titre)
                ->setNbPages($pages)
                ->setDateEdition(new \DateTime($dateEdition))
                ->setNbExemplaires($exemplaires)
                ->setPrix((float) $prix)
                ->setIsbn($isbn)
                ->setCategorie($categories[$categorieNom])
                ->setEditeur($editeurs[$editeurNom]);

            foreach ($auteurNoms as $auteurNom) {
                $auteur = $auteurs[$auteurNom] ?? $existingAuteurs[$auteurNom] ?? null;
                if ($auteur) {
                    $livre->addAuteur($auteur);
                }
            }

            $this->entityManager->persist($livre);
            $livres[$titre] = $livre;
            ++$added['livres'];
        }
        $this->entityManager->flush();

        // ---------- Utilisateurs de démonstration ----------
        $usersData = [
            ['Yasmine', 'Ben Ali', 'yasmine.benali@libraria.test', ['ROLE_ETUDIANT']],
            ['Mehdi', 'Trabelsi', 'mehdi.trabelsi@libraria.test', ['ROLE_ETUDIANT']],
            ['Sarah', 'Kacem', 'sarah.kacem@libraria.test', ['ROLE_ETUDIANT']],
            ['Karim', 'Bouazizi', 'karim.bouazizi@libraria.test', ['ROLE_ETUDIANT']],
            ['Inès', 'Chaabane', 'ines.chaabane@libraria.test', ['ROLE_ETUDIANT']],
            ['Omar', 'Jaziri', 'omar.jaziri@libraria.test', ['ROLE_ETUDIANT']],
            ['Leïla', 'Mansouri', 'leila.mansouri@libraria.test', ['ROLE_ETUDIANT']],
            ['Nour', 'Gharbi', 'nour.gharbi@libraria.test', ['ROLE_ETUDIANT']],
            ['Sami', 'Ferchichi', 'sami.ferchichi@libraria.test', ['ROLE_ETUDIANT']],
            ['Rim', 'Haddad', 'rim.haddad@libraria.test', ['ROLE_ETUDIANT']],
            ['Amel', 'Zouari', 'amel.zouari@libraria.test', ['ROLE_AGENT']],
        ];
        $userRepository = $this->entityManager->getRepository(User::class);
        $users = [];
        foreach ($usersData as [$prenom, $nom, $email, $roles]) {
            $user = $userRepository->findOneBy(['email' => $email]);
            if (!$user) {
                $user = (new User())
                    ->setPrenom($prenom)
                    ->setNom($nom)
                    ->setEmail($email)
                    ->setRoles($roles);
                $user->setPassword($this->passwordHasher->hashPassword($user, self::DEFAULT_PASSWORD));
                $this->entityManager->persist($user);
                ++$added['utilisateurs'];
            }
            $users[$email] = $user;
        }
        $this->entityManager->flush();

        // Récupère tous les adhérents (existants + nouveaux) pour les emprunts.
        $adherents = $userRepository->createQueryBuilder('u')
            ->where('u.roles NOT LIKE :agent')
            ->setParameter('agent', '%ROLE_AGENT%')
            ->orderBy('u.id', 'ASC')
            ->getQuery()
            ->getResult();

        // ---------- Emprunts ----------
        // [email adhérent, titre du livre, jours depuis l'emprunt, jours avant retour (null = en cours)]
        $empruntsData = [
            ['yasmine.benali@libraria.test', 'Le Petit Prince', 42, 28],
            ['mehdi.trabelsi@libraria.test', 'L’Étranger', 35, 21],
            ['sarah.kacem@libraria.test', 'Sapiens : Une brève histoire de l’humanité', 30, 16],
            ['karim.bouazizi@libraria.test', 'Le Hobbit', 26, 12],
            ['ines.chaabane@libraria.test', 'Puzzle', 23, 9],
            ['omar.jaziri@libraria.test', 'Chanson douce', 21, 7],
            ['leila.mansouri@libraria.test', 'Les Piliers de la Terre', 18, 5],
            ['nour.gharbi@libraria.test', 'Symfony : Développez des applications web avec Symfony', 16, 2],
            ['yasmine.benali@libraria.test', 'Le Mythe de Sisyphe', 45, null],
            ['mehdi.trabelsi@libraria.test', 'Dix petits nègres', 32, null],
            ['sarah.kacem@libraria.test', 'L’Anomalie', 24, null],
            ['karim.bouazizi@libraria.test', 'Frankenstein', 19, null],
            ['ines.chaabane@libraria.test', 'Sapiens : Une brève histoire de l’humanité', 12, null],
            ['omar.jaziri@libraria.test', 'Le Nom de la rose', 9, null],
            ['leila.mansouri@libraria.test', 'Les Villes invisibles', 6, null],
            ['nour.gharbi@libraria.test', 'La Peste', 3, null],
            ['sami.ferchichi@libraria.test', 'Astérix le Gaulois', 2, null],
            ['rim.haddad@libraria.test', 'Méditations métaphysiques', 1, null],
            ['wiwi@gmail.com', 'Le Seigneur des anneaux', 20, null],
            ['mkaouar.chayma@gmail.com', 'Meurtre sur le Nil', 15, null],
        ];

        $empruntRepository = $this->entityManager->getRepository(Emprunt::class);
        foreach ($empruntsData as [$email, $titre, $daysAgo, $daysBeforeReturn]) {
            $user = $users[$email] ?? $userRepository->findOneBy(['email' => $email]);
            $livre = $livres[$titre] ?? $livreRepository->findOneBy(['titre' => $titre]);
            if (!$user || !$livre) {
                continue;
            }
            if ($empruntRepository->findOneBy(['utilisateur' => $user, 'livre' => $livre])) {
                continue;
            }

            $dateEmprunt = new \DateTime(sprintf('-%d days', $daysAgo));
            $emprunt = (new Emprunt())
                ->setUtilisateur($user)
                ->setLivre($livre)
                ->setDateEmprunt($dateEmprunt);

            if (null !== $daysBeforeReturn) {
                $emprunt->setDateRetour($dateEmprunt->modify(sprintf('+%d days', $daysBeforeReturn)));
            }

            $this->entityManager->persist($emprunt);
            ++$added['emprunts'];
        }
        $this->entityManager->flush();

        // ---------- Réservations ----------
        // [email adhérent, titre du livre, heures depuis la réservation, statut: active|annulee|convertie]
        $reservationsData = [
            ['yasmine.benali@libraria.test', 'Le Seigneur des anneaux', 2, 'active'],
            ['mehdi.trabelsi@libraria.test', 'Dix petits nègres', 4, 'active'],
            ['sarah.kacem@libraria.test', 'L’Enfant de sable', 6, 'active'],
            ['karim.bouazizi@libraria.test', 'Les Villes invisibles', 8, 'active'],
            ['ines.chaabane@libraria.test', 'Le Barone rampante', 10, 'active'],
            ['omar.jaziri@libraria.test', 'Cent ans de solitude', 12, 'annulee'],
            ['leila.mansouri@libraria.test', 'Le Petit Prince', 14, 'convertie'],
            ['nour.gharbi@libraria.test', 'Homo Deus : Une brève histoire de l’avenir', 16, 'active'],
            ['sami.ferchichi@libraria.test', 'Une brève histoire du temps', 18, 'active'],
            ['rim.haddad@libraria.test', 'Le Capital au XXIe siècle', 20, 'annulee'],
        ];

        $reservationRepository = $this->entityManager->getRepository(Reservation::class);
        foreach ($reservationsData as [$email, $titre, $hoursAgo, $statut]) {
            $user = $users[$email] ?? $userRepository->findOneBy(['email' => $email]);
            $livre = $livres[$titre] ?? $livreRepository->findOneBy(['titre' => $titre]);
            if (!$user || !$livre) {
                continue;
            }
            if ($reservationRepository->findOneBy(['utilisateur' => $user, 'livre' => $livre])) {
                continue;
            }

            $dateReservation = new \DateTime(sprintf('-%d hours', $hoursAgo));
            $reservation = (new Reservation())
                ->setUtilisateur($user)
                ->setLivre($livre)
                ->setDateReservation(clone $dateReservation)
                ->setExpireAt((clone $dateReservation)->modify('+48 hours'));

            if ('annulee' === $statut) {
                $reservation->setDateAnnulation((clone $dateReservation)->modify('+2 hours'));
            } elseif ('convertie' === $statut) {
                $reservation->setDateEmprunt((clone $dateReservation)->modify('+3 hours'));
            }

            $this->entityManager->persist($reservation);
            ++$added['reservations'];
        }
        $this->entityManager->flush();

        $io->success('Données de démonstration ajoutées.');
        $io->table(
            ['Type', 'Nouveaux éléments'],
            [
                ['Catégories', $added['categories']],
                ['Éditeurs', $added['editeurs']],
                ['Auteurs', $added['auteurs']],
                ['Livres', $added['livres']],
                ['Utilisateurs', $added['utilisateurs']],
                ['Emprunts', $added['emprunts']],
                ['Réservations', $added['reservations']],
            ]
        );

        if ($added['utilisateurs'] > 0) {
            $io->note(sprintf(
                'Les comptes de démonstration utilisent le mot de passe « %s » (ex. agent : amel.zouari@libraria.test).',
                self::DEFAULT_PASSWORD
            ));
        }

        return Command::SUCCESS;
    }
}


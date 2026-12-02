<?php

namespace App\Tests\Controller;

use App\AI\CatalogTool;
use App\Entity\Auteur;
use App\Entity\Categorie;
use App\Entity\Editeur;
use App\Entity\Livre;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\AI\Agent\MockAgent;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

final class ApplicationTest extends WebTestCase
{
    public function testHomePageListsEverySection(): void
    {
        $client = self::createTestClient();
        $client->request('GET', '/');

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('h1', 'Gestion Bibliothèque');
        foreach (['/livre', '/auteur', '/editeur', '/categorie'] as $path) {
            self::assertSelectorExists('nav a[href="'.$path.'"]');
        }
    }

    #[DataProvider('pageProvider')]
    public function testPagesAreAccessible(string $path): void
    {
        $client = self::createTestClient();
        if (str_ends_with($path, '/new')) {
            self::loginAsAgent($client);
        }
        $client->request('GET', $path);

        self::assertResponseIsSuccessful();
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function pageProvider(): iterable
    {
        foreach (['livre', 'auteur', 'editeur', 'categorie'] as $section) {
            yield "index $section" => ["/$section"];
            yield "new $section" => ["/$section/new"];
        }
    }

    public function testCatalogueAssistantRequiresAuthentication(): void
    {
        $client = self::createTestClient();
        $client->request('GET', '/catalogue/assistant');

        self::assertResponseRedirects('/login');
    }

    public function testCatalogueAssistantPageIsAvailableToLoggedInUsers(): void
    {
        $client = self::createTestClient();
        $entityManager = self::getEntityManager();
        self::createBook($entityManager);
        $entityManager->flush();
        self::loginAsAgent($client);

        $client->request('GET', '/catalogue/assistant');

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('h1', "Agent d'analyse du catalogue");
        self::assertSelectorTextContains('.card', 'Livres');
        self::assertSelectorExists('form[action="/catalogue/assistant/ask"]');
        self::assertSelectorExists('textarea[name="question"]');
    }

    public function testCatalogueConversationIsStoredInSession(): void
    {
        $client = self::createTestClient();
        $client->disableReboot();
        self::loginAsAgent($client);

        $question = 'Quelles catégories sont peu couvertes ?';
        $answer = 'La catégorie Roman est peu couverte avec 1 livre.';
        $agent = new MockAgent([$question => $answer]);
        self::getContainer()->set('ai.agent.catalogue', $agent);

        $crawler = $client->request('GET', '/catalogue/assistant');
        $token = $crawler->filter('form[action="/catalogue/assistant/ask"] input[name="_token"]')->attr('value');

        $client->request('POST', '/catalogue/assistant/ask', [
            '_token' => $token,
            'question' => $question,
        ]);

        self::assertResponseRedirects('/catalogue/assistant');
        $agent->assertCalledWith($question);

        $client->followRedirect();
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('.bg-primary', $question);
        self::assertSelectorTextContains('.bg-body-tertiary', $answer);
    }

    public function testCatalogueToolComputesStatisticsFromTheDatabase(): void
    {
        self::createTestClient();
        $entityManager = self::getEntityManager();
        self::createBook($entityManager);
        $entityManager->flush();

        /** @var CatalogTool $tool */
        $tool = self::getContainer()->get(CatalogTool::class);
        $statistiques = $tool->statistiques();

        self::assertSame(1, $statistiques['livres']);
        self::assertSame(1, $statistiques['categories']);
        self::assertSame(1, $statistiques['editeurs']);
        self::assertSame(1, $statistiques['auteurs']);
        self::assertSame(2, $statistiques['exemplaires']);
        self::assertEqualsWithDelta(8.9, $statistiques['prix_moyen'], 0.001);

        $repartition = $tool->repartitionParCategorie();
        self::assertCount(1, $repartition);
        self::assertSame('Roman', $repartition[0]['categorie']);
        self::assertEquals(1, $repartition[0]['nombre_livres']);

        $peuCouvertes = $tool->categoriesPeuCouvertes(1);
        self::assertCount(1, $peuCouvertes);
        self::assertSame('Roman', $peuCouvertes[0]['categorie']);

        $editeurs = $tool->editeursLesPlusRepresentes(5);
        self::assertSame('Éditions Test', $editeurs[0]['editeur']);
        self::assertEquals(1, $editeurs[0]['nombre_livres']);

        $auteurs = $tool->auteursLesPlusRepresentes(5);
        self::assertCount(1, $auteurs);
        self::assertSame('Saint-Exupéry', $auteurs[0]['nom']);
    }

    public function testCreatedBookIsShownInTheList(): void
    {
        $client = self::createTestClient();
        $entityManager = self::getEntityManager();
        self::createBook($entityManager);
        $entityManager->flush();

        $crawler = $client->request('GET', '/livre');

        self::assertResponseIsSuccessful();
        self::assertStringContainsString('Le Petit Prince', $crawler->text());
    }

    public function testPublisherUsedByABookCannotBeDeleted(): void
    {
        $client = self::createTestClient();
        self::loginAsAgent($client);
        $entityManager = self::getEntityManager();
        $book = self::createBook($entityManager);
        $entityManager->flush();
        $publisherId = $book->getEditeur()->getId();

        $crawler = $client->request('GET', "/editeur/$publisherId");
        $client->submit($crawler->selectButton('Delete')->form());
        $client->followRedirect();

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('.alert-danger', 'ne peut pas être supprimé');
        $client->request('GET', "/editeur/$publisherId");
        self::assertResponseIsSuccessful();
    }

    private static function createTestClient(): KernelBrowser
    {
        $client = static::createClient();
        $entityManager = self::getEntityManager();
        $metadata = $entityManager->getMetadataFactory()->getAllMetadata();
        $schemaTool = new SchemaTool($entityManager);
        $schemaTool->dropSchema($metadata);
        $schemaTool->createSchema($metadata);

        return $client;
    }

    private static function loginAsAgent(KernelBrowser $client): void
    {
        $entityManager = self::getEntityManager();
        $user = $entityManager->getRepository(User::class)->findOneBy(['email' => 'agent@test.com']);
        if (!$user) {
            $user = new User();
            $user->setEmail('agent@test.com');
            $user->setNom('Agent');
            $user->setPrenom('Test');
            $user->setRoles(['ROLE_AGENT']);
            $hasher = static::getContainer()->get(UserPasswordHasherInterface::class);
            $user->setPassword($hasher->hashPassword($user, 'password'));
            $entityManager->persist($user);
            $entityManager->flush();
        }
        $client->loginUser($user);
    }

    private static function getEntityManager(): EntityManagerInterface
    {
        return static::getContainer()->get(EntityManagerInterface::class);
    }

    private static function createBook(EntityManagerInterface $entityManager): Livre
    {
        $editeur = (new Editeur())
            ->setNom('Éditions Test')
            ->setPays('France')
            ->setAdresse('1 rue du Test')
            ->setTelephone('0102030405');

        $categorie = (new Categorie())
            ->setDesignation('Roman')
            ->setDescription('Romans et nouvelles');

        $auteur = (new Auteur())
            ->setPrenom('Antoine')
            ->setNom('Saint-Exupéry')
            ->setBiographie('Écrivain');

        $livre = (new Livre())
            ->setTitre('Le Petit Prince')
            ->setNbPages(96)
            ->setDateEdition(new \DateTime('1943-04-06'))
            ->setNbExemplaires(2)
            ->setPrix(8.90)
            ->setIsbn('978-2-253-00844-7')
            ->setEditeur($editeur)
            ->setCategorie($categorie)
            ->addAuteur($auteur);

        self::assertTrue($auteur->getLivres()->contains($livre), 'Both sides of the association must be in sync.');

        foreach ([$editeur, $categorie, $auteur, $livre] as $entity) {
            $entityManager->persist($entity);
        }

        return $livre;
    }
}

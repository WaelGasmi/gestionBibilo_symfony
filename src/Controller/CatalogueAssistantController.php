<?php

namespace App\Controller;

use App\AI\CatalogTool;
use App\AI\CatalogueAssistant;
use Psr\Log\LoggerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_USER')]
final class CatalogueAssistantController extends AbstractController
{
    private const HISTORY_KEY = 'catalogue_assistant_history';
    private const MAX_MESSAGES = 12;
    private const CSRF_ASK = 'catalogue_assistant_ask';
    private const CSRF_CLEAR = 'catalogue_assistant_clear';

    public function __construct(
        private readonly CatalogTool $catalogTool,
        private readonly CatalogueAssistant $assistant,
        private readonly LoggerInterface $logger,
    ) {
    }

    #[Route('/catalogue/assistant', name: 'app_catalogue_assistant', methods: ['GET'])]
    public function index(Request $request): Response
    {
        return $this->render('catalogue_assistant/index.html.twig', [
            'statistiques' => $this->catalogTool->statistiques(),
            'history' => $this->getHistory($request),
        ]);
    }

    #[Route('/catalogue/assistant/ask', name: 'app_catalogue_assistant_ask', methods: ['POST'])]
    public function ask(Request $request): Response
    {
        if (!$this->isCsrfTokenValid(self::CSRF_ASK, (string) $request->request->get('_token'))) {
            throw new BadRequestHttpException('Jeton CSRF invalide.');
        }

        $question = trim((string) $request->request->get('question'));

        if ('' === $question) {
            $this->addFlash('error', 'Veuillez saisir une question sur le catalogue.');

            return $this->redirectToRoute('app_catalogue_assistant');
        }

        if (mb_strlen($question) > 500) {
            $this->addFlash('error', 'La question ne doit pas dépasser 500 caractères.');

            return $this->redirectToRoute('app_catalogue_assistant');
        }

        $history = $this->getHistory($request);

        try {
            $answer = $this->assistant->ask($question, $history);
        } catch (\Throwable $exception) {
            $this->logger->error('Échec de l\'agent d\'analyse du catalogue : {message}', [
                'message' => $exception->getMessage(),
                'exception' => $exception,
            ]);

            $this->addFlash('error', 'L\'assistant IA est momentanément indisponible. Vérifiez la configuration AI_* et la connexion au fournisseur.');

            return $this->redirectToRoute('app_catalogue_assistant');
        }

        $history[] = ['role' => 'user', 'content' => $question];
        $history[] = ['role' => 'assistant', 'content' => $answer];

        $request->getSession()->set(
            self::HISTORY_KEY,
            \array_slice($history, -self::MAX_MESSAGES),
        );

        return $this->redirectToRoute('app_catalogue_assistant');
    }

    #[Route('/catalogue/assistant/clear', name: 'app_catalogue_assistant_clear', methods: ['POST'])]
    public function clear(Request $request): Response
    {
        if (!$this->isCsrfTokenValid(self::CSRF_CLEAR, (string) $request->request->get('_token'))) {
            throw new BadRequestHttpException('Jeton CSRF invalide.');
        }

        $request->getSession()->remove(self::HISTORY_KEY);

        return $this->redirectToRoute('app_catalogue_assistant');
    }

    /**
     * @return list<array{role: 'user'|'assistant', content: string}>
     */
    private function getHistory(Request $request): array
    {
        $history = $request->getSession()->get(self::HISTORY_KEY, []);

        if (!\is_array($history)) {
            return [];
        }

        return array_values(array_filter(
            $history,
            static fn (mixed $entry): bool => \is_array($entry)
                && \in_array($entry['role'] ?? null, ['user', 'assistant'], true)
                && \is_string($entry['content'] ?? null)
                && '' !== trim($entry['content']),
        ));
    }
}

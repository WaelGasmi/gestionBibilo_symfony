<?php

namespace App\AI;

use Symfony\AI\Agent\AgentInterface;
use Symfony\AI\Platform\Message\Message;
use Symfony\AI\Platform\Message\MessageBag;
use Symfony\Component\DependencyInjection\Attribute\Target;

/**
 * Conversation avec l'agent d'analyse du catalogue.
 *
 * Le service encapsule la construction du fil de messages afin que l'interface
 * web et la commande console partagent exactement le même comportement.
 */
final class CatalogueAssistant
{
    public function __construct(
        #[Target('catalogue')]
        private readonly AgentInterface $agent,
    ) {
    }

    /**
     * @param list<array{role: 'user'|'assistant', content: string}> $history
     */
    public function ask(string $question, array $history = []): string
    {
        $messages = new MessageBag();

        foreach ($history as $entry) {
            $content = trim((string) ($entry['content'] ?? ''));

            if ('' === $content) {
                continue;
            }

            $messages->add(
                'assistant' === ($entry['role'] ?? '')
                    ? Message::ofAssistant($content)
                    : Message::ofUser($content)
            );
        }

        $messages->add(Message::ofUser($question));

        $answer = trim((string) $this->agent->call($messages)->getContent());

        if ('' === $answer) {
            throw new \RuntimeException('L\'agent IA a renvoyé une réponse vide.');
        }

        return $answer;
    }
}

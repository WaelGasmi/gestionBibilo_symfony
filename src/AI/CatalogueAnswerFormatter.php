<?php

namespace App\AI;

/**
 * Transforme la réponse JSON de l'agent en une structure prête à afficher.
 *
 * Si le modèle ne renvoie pas un JSON exploitable (ou si l'historique contient
 * d'anciennes réponses en texte brut), la réponse est présentée telle quelle
 * dans une section unique : l'interface reste donc toujours lisible.
 */
final class CatalogueAnswerFormatter
{
    private const MAX_ITEMS = 12;
    private const MAX_SECTIONS = 2;

    /**
     * @return array{
     *     title: string,
     *     summary: string,
     *     note: string,
     *     isStructured: bool,
     *     sections: list<array{title: string, icon: string, layout: string, items: list<array{label: string, value: string, detail: string}>}>
     * }
     */
    public function format(string $raw): array
    {
        $data = $this->decode($raw);

        if (null === $data) {
            return [
                'title' => 'Analyse du catalogue',
                'summary' => '',
                'note' => '',
                'isStructured' => false,
                'sections' => [[
                    'title' => 'Réponse de l’assistant',
                    'icon' => 'bi-chat-quote',
                    'layout' => 'text',
                    'items' => [[
                        'label' => '',
                        'value' => $this->legacyText($raw),
                        'detail' => '',
                    ]],
                ]],
            ];
        }

        $sections = [];
        foreach ($this->collection($data['sections'] ?? null) as $section) {
            if (!\is_array($section)) {
                continue;
            }

            $items = [];
            foreach ($this->collection($section['items'] ?? null) as $item) {
                if (!\is_array($item)) {
                    continue;
                }

                $items[] = [
                    'label' => $this->text($item['label'] ?? null, 120),
                    'value' => $this->text($item['value'] ?? null, 160),
                    'detail' => $this->text($item['detail'] ?? null, 240),
                ];
            }

            $layout = $this->text($section['layout'] ?? null, 20);

            $sections[] = [
                'title' => $this->text($section['title'] ?? null, 120) ?: 'Détails',
                'icon' => $this->icon($section['icon'] ?? null),
                'layout' => \in_array($layout, ['grid', 'list', 'text'], true) ? $layout : 'list',
                'items' => \array_slice($items, 0, self::MAX_ITEMS),
            ];

            if (\count($sections) >= self::MAX_SECTIONS) {
                break;
            }
        }

        return [
            'title' => $this->text($data['title'] ?? null, 160) ?: 'Analyse du catalogue',
            'summary' => $this->text($data['summary'] ?? null, 400),
            'note' => $this->text($data['note'] ?? null, 400),
            'isStructured' => true,
            'sections' => $sections,
        ];
    }

    private function decode(string $raw): ?array
    {
        $clean = trim($raw);

        if (str_starts_with($clean, '```')) {
            $clean = (string) preg_replace('/^```(?:json)?\s*/iu', '', $clean);
            $clean = (string) preg_replace('/\s*```$/', '', $clean);
            $clean = trim($clean);
        }

        if ($clean === '') {
            return null;
        }

        $data = json_decode($clean, true);

        if (!\is_array($data) || array_is_list($data)) {
            return null;
        }

        return $data;
    }

    /**
     * @return list<mixed>
     */
    private function collection(mixed $value): array
    {
        return \is_array($value) ? array_values($value) : [];
    }

    private function text(mixed $value, int $max): string
    {
        if (null === $value || \is_array($value) || \is_object($value) || \is_bool($value)) {
            return '';
        }

        $text = strip_tags((string) $value);
        $text = (string) preg_replace('/\*\*(.*?)\*\*/s', '$1', $text);
        $text = (string) preg_replace('/\s+/u', ' ', $text);

        return mb_substr(trim($text), 0, $max);
    }

    private function icon(mixed $value): string
    {
        $icon = $this->text($value, 60);

        return preg_match('/^bi-[a-z0-9-]{1,40}$/', $icon) ? $icon : 'bi-list-check';
    }

    /** Anciennes réponses Markdown : on retire les marqueurs pour un rendu propre. */
    private function legacyText(string $raw): string
    {
        $text = strip_tags($raw);
        $text = (string) preg_replace('/\*\*(.*?)\*\*/s', '$1', $text);
        $text = (string) preg_replace('/^#{1,6}\s*/m', '', $text);
        $text = (string) preg_replace('/^\s*[-*]\s+/m', '', $text);

        return trim($text);
    }
}

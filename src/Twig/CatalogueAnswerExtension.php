<?php

namespace App\Twig;

use App\AI\CatalogueAnswerFormatter;
use Twig\Extension\AbstractExtension;
use Twig\TwigFilter;

final class CatalogueAnswerExtension extends AbstractExtension
{
    public function __construct(
        private readonly CatalogueAnswerFormatter $formatter,
    ) {
    }

    public function getFilters(): array
    {
        return [
            new TwigFilter('catalogue_answer', $this->formatter->format(...)),
        ];
    }
}

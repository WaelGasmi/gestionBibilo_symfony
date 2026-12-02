<?php

namespace App\Command;

use App\AI\CatalogueAssistant;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(
    name: 'app:catalog:ask',
    description: 'Pose une question en langage naturel sur le catalogue de la bibliothèque',
)]
final class CatalogAskCommand extends Command
{
    public function __construct(
        private readonly CatalogueAssistant $assistant,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addArgument('question', InputArgument::REQUIRED, 'Question à poser sur le catalogue');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $question = (string) $input->getArgument('question');

        try {
            $answer = $this->assistant->ask($question);
        } catch (\Throwable $exception) {
            $io->error(\sprintf('L\'assistant IA est indisponible : %s', $exception->getMessage()));

            return Command::FAILURE;
        }

        $io->writeln($answer);

        return Command::SUCCESS;
    }
}

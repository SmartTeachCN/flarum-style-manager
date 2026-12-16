<?php

namespace SmartTeachCN\StyleManager\Console;

use Flarum\Console\AbstractCommand;
use Flarum\Foundation\ValidationException;
use SmartTeachCN\StyleManager\StyleManager;
use Symfony\Component\Console\Formatter\OutputFormatter;
use Symfony\Component\Console\Helper\Table;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Question\ConfirmationQuestion;
use Symfony\Contracts\Translation\TranslatorInterface;

abstract class StyleCommand extends AbstractCommand
{
    protected $manager;

    private $translator;

    public function __construct(StyleManager $manager, TranslatorInterface $translator)
    {
        $this->manager = $manager;
        $this->translator = $translator;
        parent::__construct();
    }

    protected function trans(string $key, array $params = []): string
    {
        return $this->translator->trans('smartteachcn-style-manager.cli.'.$key, $params);
    }

    protected function configure()
    {
        $this->addOption('json', null, InputOption::VALUE_NONE, $this->trans('json'));
    }

    final protected function fire(): int
    {
        try {
            $this->runStyles();

            return 0;
        } catch (ValidationException | \RuntimeException $exception) {
            $message = trim($exception->getMessage());
            if ($exception instanceof ValidationException && isset($exception->getAttributes()['source'])) {
                $message = str_replace('%25', '%', $message);
            }
            $this->error(OutputFormatter::escape($message));

            return 1;
        }
    }

    abstract protected function runStyles(): void;

    protected function selectedId(): ?string
    {
        $id = $this->input->getArgument('id');
        if ($id !== null && $this->input->getOption('all')) {
            throw new \RuntimeException($this->trans('choose'));
        }

        return $id;
    }

    protected function json(array $value): void
    {
        $this->output->writeln(json_encode($value, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR), OutputInterface::OUTPUT_RAW);
    }

    protected function collection(array $collection): void
    {
        if ($this->input->getOption('json')) {
            $this->json($collection);

            return;
        }

        if ($this->input->hasOption('dry-run') && $this->input->getOption('dry-run')) {
            $this->output->writeln($this->trans('dry_run'));
        }

        $this->table($collection['styles']);
    }

    protected function summaries(array $styles): array
    {
        $rows = [];
        foreach ($styles as $index => $style) {
            $rows[] = [
                'id' => $style['id'],
                'name' => $style['name'],
                'target' => $style['target'],
                'position' => $index + 1,
                'enabled' => $style['enabled'],
            ];
        }

        return $rows;
    }

    protected function table(array $styles): void
    {
        $rows = [];
        foreach ($this->summaries($styles) as $style) {
            $rows[] = [
                $style['id'], OutputFormatter::escape($style['name']), $this->trans($style['target']),
                $style['position'], $this->trans($style['enabled'] ? 'yes_label' : 'no_label'),
            ];
        }
        (new Table($this->output))->setHeaders(array_map([$this, 'trans'], ['id', 'name', 'target', 'position', 'enabled']))->setRows($rows)->render();
    }

    protected function confirm(string $message): void
    {
        if ($this->input->getOption('force')) {
            return;
        }
        if (!$this->input->isInteractive()) {
            throw new \RuntimeException($this->trans('confirm'));
        }
        if (!$this->getHelper('question')->ask($this->input, $this->output, new ConfirmationQuestion($message.' [y/N] ', false))) {
            throw new \RuntimeException($this->trans('cancel'));
        }
    }

    protected function localFile(string $path): void
    {
        if (strpos($path, '://') !== false || strpos($path, "\0") !== false || $path === '') {
            throw new \RuntimeException($this->trans('local'));
        }
    }
}

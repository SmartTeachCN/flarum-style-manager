<?php

namespace SmartTeachCN\StyleManager\Console;

use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Input\StreamableInputInterface;

class ImportCommand extends StyleCommand
{
    protected function configure()
    {
        parent::configure();
        $this->setName('style-manager:import')->setDescription($this->trans('import'))
            ->addArgument('file', InputArgument::OPTIONAL, $this->trans('source_file'), '-')
            ->addOption('replace', null, InputOption::VALUE_NONE, $this->trans('replace'))
            ->addOption('preserve-enabled', null, InputOption::VALUE_NONE, $this->trans('preserve'))
            ->addOption('dry-run', null, InputOption::VALUE_NONE, $this->trans('import_preview'))
            ->addOption('force', null, InputOption::VALUE_NONE, $this->trans('replace_force'));
    }

    protected function runStyles(): void
    {
        $revision = $this->manager->read()['revision'];
        $file = $this->input->getArgument('file');
        $replace = $this->input->getOption('replace');
        $dryRun = $this->input->getOption('dry-run');
        if ($replace && !$dryRun && !$this->input->getOption('force') && $file === '-') {
            throw new \RuntimeException($this->trans('stdin_force'));
        }
        $json = $this->readFile($file);
        if ($replace && !$dryRun) {
            $this->confirm($this->trans('replace_question'));
        }
        $this->collection($this->manager->import($revision, $json, $replace ? 'replace' : 'append', $this->input->getOption('preserve-enabled'), $dryRun));
    }

    private function readFile(string $file): string
    {
        if ($file === '-') {
            $stream = $this->input instanceof StreamableInputInterface ? $this->input->getStream() : null;
            $stream = $stream ?: STDIN;
            $json = @stream_get_contents($stream);
        } else {
            $this->localFile($file);
            if (!is_file($file)) {
                throw new \RuntimeException($this->trans('readable'));
            }
            $stream = @fopen($file, 'rb');
            if ($stream === false) {
                throw new \RuntimeException($this->trans('open'));
            }
            try {
                $json = @stream_get_contents($stream);
            } finally {
                fclose($stream);
            }
        }
        if ($json === false) {
            throw new \RuntimeException($this->trans('read'));
        }

        return $json;
    }
}

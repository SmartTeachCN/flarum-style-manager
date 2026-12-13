<?php

namespace SmartTeachCN\StyleManager\Console;

use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputOption;

class ExportCommand extends StyleCommand
{
    protected function configure()
    {
        parent::configure();
        $this->setName('style-manager:export')->setDescription($this->trans('export'))
            ->addArgument('file', InputArgument::OPTIONAL, $this->trans('destination'), '-')
            ->addOption('id', null, InputOption::VALUE_REQUIRED, $this->trans('export_id'))
            ->addOption('force', null, InputOption::VALUE_NONE, $this->trans('overwrite'));
    }

    protected function runStyles(): void
    {
        $document = $this->manager->export($this->input->getOption('id'));
        $file = $this->input->getArgument('file');
        if ($file === '-') {
            $this->json($document);

            return;
        }
        $this->localFile($file);
        $json = json_encode($document, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR)."\n";
        $this->writeFile($file, $json, $this->input->getOption('force'));
        if ($this->input->getOption('json')) {
            $this->json(['file' => $file]);
        } else {
            $this->output->writeln($this->trans('exported', ['{file}' => $file]), \Symfony\Component\Console\Output\OutputInterface::OUTPUT_RAW);
        }
    }

    private function writeFile(string $file, string $json, bool $force): void
    {
        if (is_link($file) || (file_exists($file) && !is_file($file))) {
            throw new \RuntimeException($this->trans('regular'));
        }
        $temporary = null;
        if ($force) {
            $directory = realpath(dirname($file));
            if ($directory === false || !is_writable($directory)) {
                throw new \RuntimeException($this->trans('not_writable'));
            }
            $temporary = @tempnam($directory, '.style-manager-');
            if ($temporary === false) {
                throw new \RuntimeException($this->trans('temp_file'));
            }
            $stream = @fopen($temporary, 'wb');
        } else {
            $stream = @fopen($file, 'xb');
        }
        if ($stream === false) {
            if ($temporary !== null) {
                @unlink($temporary);
            }
            throw new \RuntimeException($this->trans('create_file'));
        }
        $complete = false;
        try {
            $length = strlen($json);
            $offset = 0;
            while ($offset < $length) {
                $written = @fwrite($stream, $offset === 0 ? $json : substr($json, $offset));
                if ($written === false || $written === 0) {
                    throw new \RuntimeException($this->trans('write'));
                }
                $offset += $written;
            }
            if (!@fflush($stream)) {
                throw new \RuntimeException($this->trans('flush'));
            }
            fclose($stream);
            $stream = null;
            if ($temporary !== null && !@rename($temporary, $file)) {
                throw new \RuntimeException($this->trans('rename'));
            }
            $complete = true;
        } finally {
            if (is_resource($stream)) {
                fclose($stream);
            }
            if (!$complete) {
                @unlink($temporary ?? $file);
            }
        }
    }
}

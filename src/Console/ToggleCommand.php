<?php

namespace SmartTeachCN\StyleManager\Console;

use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputOption;

abstract class ToggleCommand extends StyleCommand
{
    protected function configure()
    {
        parent::configure();
        $this->addArgument('id', InputArgument::OPTIONAL, $this->trans('id_help'))
            ->addOption('all', null, InputOption::VALUE_NONE, $this->trans('all'))
            ->addOption('dry-run', null, InputOption::VALUE_NONE, $this->trans('preview'));
    }

    protected function toggle(bool $enabled): void
    {
        $id = $this->selectedId();
        if ($enabled && $id === null && !$this->input->getOption('all')) {
            throw new \RuntimeException($this->trans('required'));
        }
        $this->collection($this->manager->setEnabled($id, $enabled, $this->input->getOption('dry-run')));
    }
}

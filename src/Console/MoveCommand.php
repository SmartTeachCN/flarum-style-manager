<?php

namespace SmartTeachCN\StyleManager\Console;

use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputOption;

class MoveCommand extends StyleCommand
{
    protected function configure()
    {
        parent::configure();
        $this->setName('style-manager:move')->setDescription($this->trans('move'))
            ->addArgument('id', InputArgument::REQUIRED, $this->trans('id_help'))
            ->addArgument('position', InputArgument::REQUIRED, $this->trans('position_help'))
            ->addOption('dry-run', null, InputOption::VALUE_NONE, $this->trans('preview'));
    }

    protected function runStyles(): void
    {
        $position = filter_var($this->input->getArgument('position'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($position === false) {
            throw new \RuntimeException($this->trans('invalid_position'));
        }
        $this->collection($this->manager->move($this->input->getArgument('id'), $position, $this->input->getOption('dry-run')));
    }
}

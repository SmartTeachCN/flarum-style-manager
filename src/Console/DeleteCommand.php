<?php

namespace SmartTeachCN\StyleManager\Console;

use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputOption;

class DeleteCommand extends StyleCommand
{
    protected function configure()
    {
        parent::configure();
        $this->setName('style-manager:delete')->setDescription($this->trans('delete'))
            ->addArgument('id', InputArgument::REQUIRED, $this->trans('id_help'))
            ->addOption('force', null, InputOption::VALUE_NONE, $this->trans('delete_force'))
            ->addOption('dry-run', null, InputOption::VALUE_NONE, $this->trans('delete_preview'));
    }

    protected function runStyles(): void
    {
        $id = $this->input->getArgument('id');
        $this->collection($this->manager->delete($id, $this->input->getOption('dry-run'), function () use ($id) {
            $this->confirm($this->trans('delete_question', ['{id}' => $id]));
        }));
    }
}

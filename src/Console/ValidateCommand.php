<?php

namespace SmartTeachCN\StyleManager\Console;

use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputOption;

class ValidateCommand extends StyleCommand
{
    protected function configure()
    {
        parent::configure();
        $this->setName('style-manager:validate')->setDescription($this->trans('validate'))
            ->addArgument('id', InputArgument::OPTIONAL, $this->trans('validate_id'))
            ->addOption('all', null, InputOption::VALUE_NONE, $this->trans('validate_all'));
    }

    protected function runStyles(): void
    {
        $styles = $this->manager->validate($this->selectedId());
        if ($this->input->getOption('json')) {
            $this->json(['valid' => true, 'styles' => $styles]);
        } else {
            $this->output->writeln($this->trans('validated', ['{count}' => count($styles)]));
        }
    }
}

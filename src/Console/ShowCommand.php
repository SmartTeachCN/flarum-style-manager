<?php

namespace SmartTeachCN\StyleManager\Console;

use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Output\OutputInterface;

class ShowCommand extends StyleCommand
{
    protected function configure()
    {
        parent::configure();
        $this->setName('style-manager:show')->setDescription($this->trans('show'))
            ->addArgument('id', InputArgument::REQUIRED, $this->trans('id_help'));
    }

    protected function runStyles(): void
    {
        $style = $this->manager->show($this->input->getArgument('id'));
        if ($this->input->getOption('json')) {
            $this->json($style);

            return;
        }
        $style['enabled'] = $this->trans($style['enabled'] ? 'yes_label' : 'no_label');
        $style['target'] = $this->trans($style['target']);
        foreach (['id', 'name', 'note', 'target', 'position', 'enabled', 'source'] as $field) {
            $this->output->writeln($this->trans($field).': '.($field === 'source' ? "\n" : '').$style[$field], OutputInterface::OUTPUT_RAW);
        }
    }
}

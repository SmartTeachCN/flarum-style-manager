<?php

namespace SmartTeachCN\StyleManager\Console;

class ListCommand extends StyleCommand
{
    protected function configure()
    {
        parent::configure();
        $this->setName('style-manager:list')->setDescription($this->trans('list'));
    }

    protected function runStyles(): void
    {
        $styles = $this->manager->read()['styles'];
        if ($this->input->getOption('json')) {
            $this->json($this->summaries($styles));
        } else {
            $this->table($styles);
        }
    }
}

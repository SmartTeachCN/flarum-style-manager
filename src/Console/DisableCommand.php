<?php

namespace SmartTeachCN\StyleManager\Console;

class DisableCommand extends ToggleCommand
{
    protected function configure()
    {
        parent::configure();
        $this->setName('style-manager:disable')->setDescription($this->trans('disable'));
    }

    protected function runStyles(): void
    {
        $this->toggle(false);
    }
}

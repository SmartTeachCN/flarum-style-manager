<?php

namespace SmartTeachCN\StyleManager\Console;

class EnableCommand extends ToggleCommand
{
    protected function configure()
    {
        parent::configure();
        $this->setName('style-manager:enable')->setDescription($this->trans('enable'));
    }

    protected function runStyles(): void
    {
        $this->toggle(true);
    }
}

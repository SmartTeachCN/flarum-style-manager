<?php

/*
 * This file is part of smartteachcn/flarum-style-manager.
 *
 * Copyright (c) 2026 SmartTeachCN.
 *
 * For the full copyright and license information, please view the LICENSE.md
 * file that was distributed with this source code.
 */

namespace SmartTeachCN\StyleManager;

use Flarum\Extend;
use Flarum\Frontend\Document;

return [
    (new Extend\Frontend('forum'))
        ->content(function (Document $document) {
            resolve(StyleAssets::class)->append($document, 'forum');
        }),
    (new Extend\Frontend('admin'))
        ->js(__DIR__.'/js/dist/admin.js')
        ->css(__DIR__.'/less/admin.less')
        ->content(function (Document $document) {
            resolve(StyleAssets::class)->append($document, 'admin');
        }),
    (new Extend\Routes('api'))
        ->get('/style-manager', 'style-manager.index', StylesController::class)
        ->put('/style-manager', 'style-manager.update', StylesController::class)
        ->get('/style-manager/export', 'style-manager.export', StylesController::class)
        ->post('/style-manager/import', 'style-manager.import', StylesController::class),
    (new Extend\Console())
        ->command(Console\ListCommand::class)
        ->command(Console\ShowCommand::class)
        ->command(Console\EnableCommand::class)
        ->command(Console\DisableCommand::class)
        ->command(Console\ValidateCommand::class)
        ->command(Console\ExportCommand::class)
        ->command(Console\ImportCommand::class)
        ->command(Console\MoveCommand::class)
        ->command(Console\DeleteCommand::class),
    new Extend\Locales(__DIR__.'/locale'),
];

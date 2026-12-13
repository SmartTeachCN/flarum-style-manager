<?php

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Schema\Builder;

return [
    'up' => function (Builder $schema) {
        $schema->create('style_manager', function (Blueprint $table) {
            $table->char('revision', 32)->primary();
            $table->longText('styles');
            $table->longText('forum_css')->nullable();
            $table->longText('admin_css')->nullable();
        });

        // One ordered collection and its two outputs are published atomically.
        $schema->getConnection()->table('style_manager')->insert([
            'revision' => bin2hex(random_bytes(16)),
            'styles' => '[]',
        ]);
    },
    'down' => function (Builder $schema) {
        $schema->drop('style_manager');
    },
];

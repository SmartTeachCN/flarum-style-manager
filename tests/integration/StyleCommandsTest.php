<?php

namespace SmartTeachCN\StyleManager\Tests\integration;

use Flarum\Locale\LocaleManager;
use Flarum\Testing\integration\ConsoleTestCase;
use SmartTeachCN\StyleManager\StyleManager;
use Symfony\Component\Console\Tester\CommandTester;

class StyleCommandsTest extends ConsoleTestCase
{
    private const FIRST = [
        'name' => 'Header <info>literal</info>', 'note' => "Internal note\n第二行",
        'target' => 'forum', 'enabled' => true, 'source' => '.Header { width: 10%; }',
    ];
    private const SECOND = [
        'name' => 'Override', 'note' => '', 'target' => 'both', 'enabled' => false,
        'source' => '.Header { width: 20%; }',
    ];

    protected function setUp(): void
    {
        parent::setUp();
        $this->extension('smartteachcn-style-manager');
        $this->config('debug', false);
    }

    public function test_list_and_show_expose_stable_ids_order_and_complete_details(): void
    {
        $collection = $this->seed();
        $styles = $collection['styles'];
        $list = $this->command('list', ['--json' => true]);
        $this->success($list);
        $rows = $this->decode($list);
        $this->assertSame([
            ['id' => $styles[0]['id'], 'name' => self::FIRST['name'], 'target' => 'forum', 'position' => 1, 'enabled' => true],
            ['id' => $styles[1]['id'], 'name' => self::SECOND['name'], 'target' => 'both', 'position' => 2, 'enabled' => false],
        ], $rows);
        $this->assertMatchesRegularExpression('/^[0-9a-f]{16}$/D', $styles[0]['id']);
        $table = $this->command('list');
        $this->success($table);
        $this->assertStringContainsString(self::FIRST['name'], $table->getDisplay());
        foreach (['ID', 'Name', 'Target', 'Position', 'Enabled'] as $heading) {
            $this->assertStringContainsString($heading, $table->getDisplay());
        }
        $show = $this->command('show', ['id' => $styles[0]['id'], '--json' => true]);
        $this->success($show);
        $this->assertSame(['position' => 1] + $styles[0], $this->decode($show));
        $human = $this->command('show', ['id' => $styles[0]['id']]);
        $this->success($human);
        foreach (['name', 'note', 'source'] as $field) {
            $this->assertStringContainsString(self::FIRST[$field], $human->getDisplay());
        }
        $this->assertSame($collection, $this->manager()->read());
    }

    public function test_export_stdout_is_portable_json_and_round_trips_from_stdin(): void
    {
        $before = $this->seed();
        foreach ([[], ['file' => '-'], ['--json' => true]] as $arguments) {
            $export = $this->command('export', $arguments);
            $this->success($export);
            $this->assertEquals($this->document([self::FIRST, self::SECOND]), $this->decode($export));
            $this->assertStringNotContainsString($before['revision'], $export->getDisplay());
            $this->assertStringNotContainsString($before['styles'][0]['id'], $export->getDisplay());
        }
        $single = $this->command('export', ['--id' => $before['styles'][1]['id']]);
        $this->success($single);
        $this->assertEquals($this->document([self::SECOND]), $this->decode($single));
        $import = $this->command('import', ['--json' => true], [$export->getDisplay()]);
        $this->success($import);
        $after = $this->decode($import);
        $this->assertSame($after, $this->manager()->read());
        $this->assertSame($before['styles'], array_slice($after['styles'], 0, 2));
        $this->assertNotSame($before['styles'][0]['id'], $after['styles'][2]['id']);
        $this->assertNotSame($before['styles'][1]['id'], $after['styles'][3]['id']);
        foreach (array_slice($after['styles'], 2) as $style) {
            $this->assertFalse($style['enabled']);
        }
        $this->assertSame(self::FIRST['source'], $after['styles'][2]['source']);
    }

    public function test_import_preserves_enabled_only_when_requested_and_replace_preview_is_safe(): void
    {
        $before = $this->seed();
        $json = json_encode($this->document([self::FIRST]));
        $preview = $this->command('import', ['file' => '-', '--replace' => true, '--preserve-enabled' => true, '--dry-run' => true, '--json' => true], [$json]);
        $this->success($preview);
        $this->assertCount(1, $this->decode($preview)['styles']);
        $this->assertTrue($this->decode($preview)['styles'][0]['enabled']);
        $this->assertSame($before, $this->manager()->read());
        $rejected = $this->command('import', ['--replace' => true, '--json' => true], [$json, 'yes']);
        $this->failure($rejected, '--force');
        $this->assertSame($before, $this->manager()->read());
        $replace = $this->command('import', ['file' => '-', '--replace' => true, '--force' => true, '--preserve-enabled' => true, '--json' => true], [$json]);
        $this->success($replace);
        $after = $this->decode($replace);
        $this->assertCount(1, $after['styles']);
        $this->assertTrue($after['styles'][0]['enabled']);
        $this->assertNotSame($before['styles'][0]['id'], $after['styles'][0]['id']);
        $this->assertSame($after, $this->manager()->read());
    }

    public function test_file_replace_requires_confirmation_or_force_and_never_prompts_into_json(): void
    {
        $before = $this->seed();
        $file = tempnam(sys_get_temp_dir(), 'style-manager-import-');
        file_put_contents($file, json_encode($this->document([self::SECOND])));
        try {
            $preview = $this->command('import', ['file' => $file, '--replace' => true, '--dry-run' => true, '--json' => true]);
            $this->success($preview);
            $this->assertSame([self::SECOND['name']], array_column($this->decode($preview)['styles'], 'name'));
            $this->assertSame($before, $this->manager()->read());
            $this->failure($this->command('import', ['file' => $file, '--replace' => true]), '--force');
            $cancel = $this->command('import', ['file' => $file, '--replace' => true], ['no'], true);
            $this->failure($cancel, 'Cancelled');
            $this->assertSame($before, $this->manager()->read());
            $confirm = $this->command('import', ['file' => $file, '--replace' => true, '--json' => true], ['yes'], true);
            $this->assertSame(0, $confirm->getStatusCode(), $confirm->getErrorOutput());
            $this->assertStringContainsString('Replace all managed styles?', $confirm->getErrorOutput());
            $this->assertCount(1, $this->decode($confirm)['styles']);
            $this->assertSame(self::SECOND['name'], $this->decode($confirm)['styles'][0]['name']);
        } finally {
            unlink($file);
        }
    }

    public function test_move_toggle_delete_and_dry_runs_use_ids_and_preserve_load_order(): void
    {
        $before = $this->seed();
        $first = $before['styles'][0]['id'];
        $second = $before['styles'][1]['id'];
        $cases = [
            ['move', ['id' => $second, 'position' => '1']],
            ['disable', ['id' => $first]],
            ['disable', []],
            ['enable', ['id' => $second]],
            ['enable', ['--all' => true]],
            ['delete', ['id' => $first]],
        ];
        foreach ($cases as [$name, $arguments]) {
            $preview = $this->command($name, $arguments + ['--dry-run' => true, '--json' => true]);
            $this->success($preview);
            $predicted = $this->decode($preview)['styles'];
            $expected = $before['styles'];
            if ($name === 'move') {
                $expected = array_reverse($expected);
            } elseif ($name === 'delete') {
                $expected = [$expected[1]];
            } else {
                foreach ($expected as &$style) {
                    if (!isset($arguments['id']) || $style['id'] === $arguments['id']) {
                        $style['enabled'] = $name === 'enable';
                    }
                }
                unset($style);
            }
            $this->assertSame($expected, $predicted);
            $this->assertSame($before, $this->manager()->read());
        }
        $move = $this->command('move', ['id' => $second, 'position' => '1', '--json' => true]);
        $this->success($move);
        $this->assertSame([$second, $first], array_column($this->decode($move)['styles'], 'id'));
        $this->assertSame([1, 2], array_column($this->decode($this->command('list', ['--json' => true])), 'position'));
        $this->success($this->command('enable', ['id' => $second]));
        $this->success($this->command('disable', ['id' => $first]));
        $this->assertSame([true, false], array_column($this->manager()->read()['styles'], 'enabled'));
        $this->success($this->command('enable', ['--all' => true]));
        $this->assertSame([true, true], array_column($this->manager()->read()['styles'], 'enabled'));
        $this->success($this->command('disable', ['--all' => true]));
        $this->assertSame([false, false], array_column($this->manager()->read()['styles'], 'enabled'));
        $show = $this->command('show', ['id' => $second, '--json' => true]);
        $this->success($show);
        $this->assertSame(1, $this->decode($show)['position']);
        $this->assertSame($second, $this->decode($show)['id']);
        $delete = $this->command('delete', ['id' => $second, '--force' => true, '--json' => true]);
        $this->success($delete);
        $this->assertSame([$first], array_column($this->decode($delete)['styles'], 'id'));
        $this->assertSame($this->decode($delete), $this->manager()->read());
        $this->failure($this->command('show', ['id' => $second]), '');
    }

    public function test_delete_rejects_automation_without_force_and_defaults_to_no(): void
    {
        $before = $this->seed();
        $id = $before['styles'][0]['id'];
        $this->failure($this->command('delete', ['id' => $id]), '--force');
        foreach (['', 'no'] as $answer) {
            $this->failure($this->command('delete', ['id' => $id], [$answer], true), 'Cancelled');
            $this->assertSame($before, $this->manager()->read());
        }
        $confirmed = $this->command('delete', ['id' => $id, '--json' => true], ['yes'], true);
        $this->assertSame(0, $confirmed->getStatusCode(), $confirmed->getErrorOutput());
        $this->assertStringContainsString('Delete style '.$id, $confirmed->getErrorOutput());
        $this->assertSame([$before['styles'][1]['id']], array_column($this->decode($confirmed)['styles'], 'id'));
    }

    public function test_invalid_ids_positions_selections_and_imports_fail_without_mutation(): void
    {
        $before = $this->seed();
        $id = $before['styles'][0]['id'];
        foreach (['show', 'enable', 'disable', 'validate', 'delete'] as $name) {
            $this->failure($this->command($name, ['id' => 'ffffffffffffffff']), '');
        }
        $this->failure($this->command('export', ['--id' => 'ffffffffffffffff']), '');
        $this->failure($this->command('move', ['id' => 'ffffffffffffffff', 'position' => '1']), '');
        foreach (['0', '-1', '1.5', '2x', '9999999999999999999999999999999', '3'] as $position) {
            $this->failure($this->command('move', ['id' => $id, 'position' => $position]), '');
        }
        $this->failure($this->command('enable'), 'ID or --all');
        foreach (['enable', 'disable'] as $name) {
            $this->failure($this->command($name, ['id' => $id, '--all' => true]), 'not both');
        }
        $broken = self::FIRST;
        $broken['enabled'] = false;
        $broken['source'] = '.Header { color: @missing; }';
        foreach (['not json', '{}', json_encode($this->document([$broken])), json_encode(['schemaVersion' => 99] + $this->document([]))] as $json) {
            $this->failure($this->command('import', [], [$json]), '');
        }
        $this->assertSame($before, $this->manager()->read());
    }

    public function test_validation_includes_disabled_sources_and_emergency_disable_never_compiles(): void
    {
        $before = $this->seed();
        $valid = $this->command('validate', ['--json' => true]);
        $this->success($valid);
        $this->assertSame(['valid' => true, 'styles' => $before['styles']], $this->decode($valid));
        $this->assertSame($this->decode($valid), $this->decode($this->command('validate', ['--all' => true, '--json' => true])));
        $this->failure($this->command('validate', ['id' => $before['styles'][0]['id'], '--all' => true]), 'not both');
        $one = $this->command('validate', ['id' => $before['styles'][0]['id'], '--json' => true]);
        $this->success($one);
        $this->assertSame([$before['styles'][0]], $this->decode($one)['styles']);
        $styles = $before['styles'];
        $styles[1]['source'] = ".Header {\n width: 10%;\n color: @missing;\n}";
        $this->database()->table('style_manager')->update(['styles' => json_encode($styles)]);
        $corrupt = $this->manager()->read();
        $this->failure($this->command('validate'), 'line 3');
        $this->failure($this->command('validate', ['id' => $styles[1]['id']]), 'line 3');
        $this->failure($this->command('enable', ['--all' => true]), '');
        $this->assertSame($corrupt, $this->manager()->read());
        $preview = $this->command('disable', ['--dry-run' => true, '--json' => true]);
        $this->success($preview);
        $this->assertSame([false, false], array_column($this->decode($preview)['styles'], 'enabled'));
        $this->assertSame($corrupt, $this->manager()->read());
        $disable = $this->command('disable', ['--json' => true]);
        $this->success($disable);
        $after = $this->decode($disable);
        $this->assertSame(array_column($styles, 'id'), array_column($after['styles'], 'id'));
        $this->assertSame(array_column($styles, 'source'), array_column($after['styles'], 'source'));
        $this->assertSame([false, false], array_column($after['styles'], 'enabled'));
        $this->assertNotSame($corrupt['revision'], $after['revision']);
        $row = $this->database()->table('style_manager')->first();
        $this->assertNull($row->forum_css);
        $this->assertNull($row->admin_css);
        $this->success($this->command('disable'));
    }

    public function test_export_files_refuse_overwrite_and_unsafe_paths_and_import_reads_files(): void
    {
        $this->seed();
        $file = tempnam(sys_get_temp_dir(), 'style-manager-export-');
        $link = $file.'-link';
        file_put_contents($file, 'keep this file');
        try {
            $this->failure($this->command('export', ['file' => $file]), '--force');
            $this->assertSame('keep this file', file_get_contents($file));
            $this->success($this->command('export', ['file' => $file, '--force' => true]));
            $this->assertEquals($this->document([self::FIRST, self::SECOND]), json_decode(file_get_contents($file), true, 512, JSON_THROW_ON_ERROR));
            $exported = file_get_contents($file);
            $preview = $this->command('import', ['file' => $file, '--dry-run' => true, '--json' => true]);
            $this->success($preview);
            $this->assertSame([self::FIRST['name'], self::SECOND['name'], self::FIRST['name'], self::SECOND['name']], array_column($this->decode($preview)['styles'], 'name'));
            symlink($file, $link);
            $this->failure($this->command('export', ['file' => $link, '--force' => true]), 'symlink');
            $this->assertSame($exported, file_get_contents($file));
            $this->failure($this->command('export', ['file' => dirname($file), '--force' => true]), 'regular file');
            $this->failure($this->command('export', ['file' => 'php://output', '--force' => true]), 'local file');
            $this->failure($this->command('import', ['file' => 'php://stdin']), 'local file');
            $this->failure($this->command('import', ['file' => $file.'-missing']), 'regular file');
            $this->failure($this->command('export', ['file' => $file.'-missing/file.json', '--force' => true]), 'directory');
            unlink($file);
            $this->success($this->command('export', ['file' => $file, '--json' => true]));
            $this->assertEquals($this->document([self::FIRST, self::SECOND]), json_decode(file_get_contents($file), true, 512, JSON_THROW_ON_ERROR));
        } finally {
            if (is_link($link)) {
                unlink($link);
            }
            if (file_exists($file)) {
                unlink($file);
            }
        }
    }

    public function test_uninitialized_storage_reports_migration_command_and_exits_one(): void
    {
        $this->manager();
        $this->database()->table('style_manager')->delete();
        foreach (['list', 'disable', 'export', 'validate'] as $name) {
            $command = $this->command($name, ['--json' => true]);
            $this->assertSame(1, $command->getStatusCode());
            $this->assertSame('', $command->getDisplay());
            $this->assertStringContainsString('php flarum migrate', $command->getErrorOutput());
        }
    }

    private function manager(): StyleManager
    {
        $container = $this->app()->getContainer();
        $container->make(LocaleManager::class)->addTranslations('en', __DIR__.'/../../locale/en.yml');

        return $container->make(StyleManager::class);
    }

    private function seed(): array
    {
        $manager = $this->manager();

        return $manager->import($manager->read()['revision'], json_encode($this->document([self::FIRST, self::SECOND])), 'replace', true, false);
    }

    private function document(array $styles): array
    {
        return ['format' => 'smartteachcn-style-manager', 'schemaVersion' => 1, 'styles' => $styles];
    }

    private function command(string $name, array $arguments = [], array $inputs = [], bool $interactive = false): CommandTester
    {
        $tester = new CommandTester($this->console()->find('style-manager:'.$name));
        $tester->setInputs($inputs);
        $tester->execute($arguments, ['interactive' => $interactive, 'capture_stderr_separately' => true, 'decorated' => true]);

        return $tester;
    }

    private function decode(CommandTester $command): array
    {
        return json_decode($command->getDisplay(), true, 512, JSON_THROW_ON_ERROR);
    }

    private function success(CommandTester $command): void
    {
        $this->assertSame(0, $command->getStatusCode(), $command->getErrorOutput());
        $this->assertSame('', $command->getErrorOutput());
    }

    private function failure(CommandTester $command, string $message): void
    {
        $this->assertSame(1, $command->getStatusCode());
        $this->assertSame('', $command->getDisplay());
        $this->assertNotSame('', trim($command->getErrorOutput()));
        if ($message !== '') {
            $this->assertStringContainsString($message, $command->getErrorOutput());
        }
    }
}

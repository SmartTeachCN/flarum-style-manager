<?php

namespace SmartTeachCN\StyleManager\Tests\integration;

use Flarum\Extend\ExtenderInterface;
use Flarum\Extension\Extension;
use Flarum\Extension\ExtensionManager;
use Flarum\Locale\LocaleManager;
use Flarum\Testing\integration\ConsoleTestCase;
use Flarum\Testing\integration\Extension\ExtensionManagerIncludeCurrent;
use Illuminate\Contracts\Container\Container;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Database\Schema\Blueprint;
use SmartTeachCN\StyleManager\StyleRepository;
use Symfony\Component\Console\Tester\ApplicationTester;

class StyleMigrationTest extends ConsoleTestCase
{
    public const ID = 'smartteachcn-style-manager';
    private const API = '/api/style-manager';

    private $manager;

    private function bootExtension(bool $enabled): void
    {
        $this->config('debug', false);
        // The usual extension() helper runs migrations before registering the extension.
        $this->extend(new class($enabled) implements ExtenderInterface {
            private $enabled;

            public function __construct(bool $enabled)
            {
                $this->enabled = $enabled;
            }

            public function extend(Container $container, ?Extension $extension = null): void
            {
                $manager = $container->make(ExtensionManagerIncludeCurrent::class, ['enabledIds' => [StyleMigrationTest::ID]]);
                $container->instance(ExtensionManager::class, $manager);

                // MySQL commits DDL implicitly. Only wrap HTTP requests in test transactions.
                $container->make(ConnectionInterface::class)->rollBack();
                $manager->migrateDown($manager->getExtension(StyleMigrationTest::ID));
                if ($this->enabled) {
                    $manager->booted = true;
                    $manager->extend($container);
                    // This boot bypasses Locales::onEnable and shares storage with disabled boots.
                    $container->make(LocaleManager::class)->clearCache();
                }
            }
        });
        $this->manager = $this->app()->getContainer()->make(ExtensionManager::class);
    }

    protected function tearDown(): void
    {
        parent::tearDown();
        $this->manager->migrateDown($this->manager->getExtension(self::ID));
    }

    public function test_first_enable_installs_a_single_editable_collection(): void
    {
        $this->bootExtension(false);
        $this->assertFalse($this->database()->getSchemaBuilder()->hasTable('style_manager'));
        $this->assertCommandStatus(0, ['command' => 'extension:enable', 'extension-id' => self::ID]);

        $this->assertSame(1, $this->database()->table('style_manager')->count());
        $repository = $this->app()->getContainer()->make(StyleRepository::class);
        $this->assertTrue($repository->isInitialized());
        $this->assertSame([], $repository->read()['styles']);
    }

    public function test_already_enabled_extension_can_render_then_migrate_without_reenabling(): void
    {
        $this->bootExtension(true);
        $this->database()->beginTransaction();
        $this->assertUninitialized();
        $this->database()->rollBack();
        $this->assertFalse($this->database()->getSchemaBuilder()->hasTable('style_manager'));

        $this->assertCommandStatus(0, ['command' => 'migrate']);
        $this->database()->beginTransaction();
        $this->assertCanPublish();
        $revision = $this->database()->table('style_manager')->value('revision');
        $this->assertCommandStatus(0, ['command' => 'migrate']);
        $this->assertSame(1, $this->database()->table('style_manager')->count());
        $this->assertSame($revision, $this->database()->table('style_manager')->value('revision'));
    }

    public function test_partial_schema_does_not_break_either_frontend(): void
    {
        $this->bootExtension(true);
        $schema = $this->database()->getSchemaBuilder();
        $schema->create('style_manager', function (Blueprint $table) {
            $table->char('revision', 32);
        });

        try {
            $this->database()->beginTransaction();
            $this->assertUninitialized();
        } finally {
            $this->database()->rollBack();
            $schema->drop('style_manager');
        }
    }

    public function test_table_awaiting_its_initial_row_does_not_break_either_frontend(): void
    {
        $this->bootExtension(true);
        $this->assertCommandStatus(0, ['command' => 'migrate']);
        $this->database()->beginTransaction();
        $this->database()->table('style_manager')->delete();
        $this->assertUninitialized();
    }

    private function assertUninitialized(): void
    {
        foreach (['/', '/admin'] as $path) {
            $response = $this->send($this->request('GET', $path, ['authenticatedAs' => 1]));
            $this->assertSame(200, $response->getStatusCode());
            $this->assertStringNotContainsString('/assets/style-manager/', (string) $response->getBody());
        }

        foreach (['GET', 'PUT'] as $method) {
            $response = $this->send($this->request($method, self::API, ['authenticatedAs' => 1, 'json' => ['styles' => []]]));
            $this->assertSame(422, $response->getStatusCode());
            $this->assertStringContainsString('php flarum migrate', (string) $response->getBody());
        }
        $this->assertStringContainsString('php flarum migrate', $this->assertCommandStatus(1, ['command' => 'style-manager:disable']));
    }

    private function assertCommandStatus(int $expected, array $input): string
    {
        $tester = new ApplicationTester($this->console());
        $status = $tester->run($input);
        $this->assertSame($expected, $status, $tester->getDisplay());

        return $tester->getDisplay();
    }

    private function assertCanPublish(): void
    {
        $response = $this->send($this->request('GET', self::API, ['authenticatedAs' => 1]));
        $this->assertSame(200, $response->getStatusCode());
        $collection = json_decode((string) $response->getBody(), true);
        $this->assertSame([], $collection['styles']);
        $collection['styles'][] = [
            'name' => 'Migrated style', 'note' => '', 'source' => '.Header { height: 41px; }',
            'target' => 'both', 'enabled' => true,
        ];
        $saved = $this->send($this->request('PUT', self::API, ['authenticatedAs' => 1, 'json' => $collection]));
        $this->assertSame(200, $saved->getStatusCode());
        $revision = json_decode((string) $saved->getBody(), true)['revision'];
        foreach (['forum' => '/', 'admin' => '/admin'] as $target => $path) {
            $page = $this->send($this->request('GET', $path, ['authenticatedAs' => 1]));
            $this->assertSame(200, $page->getStatusCode());
            $this->assertStringContainsString("/assets/style-manager/$target-$revision.css", (string) $page->getBody());
        }
    }
}

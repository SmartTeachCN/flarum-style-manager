<?php

namespace SmartTeachCN\StyleManager\Tests\integration;

use Flarum\Locale\LocaleManager;
use Flarum\Testing\integration\ConsoleTestCase;
use Flarum\Testing\integration\RetrievesAuthorizedUsers;

class StyleManagerTest extends ConsoleTestCase
{
    use RetrievesAuthorizedUsers;

    private const API = '/api/style-manager';
    private const FIRST = [
        'name' => 'Header', 'note' => 'Internal note', 'source' => '@size: 13px; .Header { height: @size; }',
        'target' => 'forum', 'enabled' => true,
    ];
    private const SECOND = [
        'name' => 'Override', 'note' => '', 'source' => '.Header { height: 21px; }',
        'target' => 'both', 'enabled' => true,
    ];

    protected function setUp(): void
    {
        parent::setUp();
        $this->extension('smartteachcn-style-manager');
        $this->config('debug', false);
    }

    public function test_only_admins_can_read_or_publish(): void
    {
        $this->prepareDatabase(['users' => [$this->normalUser()]]);
        $this->assertContains($this->send($this->request('GET', self::API))->getStatusCode(), [401, 403]);
        foreach (['GET', 'PUT'] as $method) {
            $response = $this->send($this->request($method, self::API, ['authenticatedAs' => 2, 'json' => ['styles' => []]]));
            $this->assertSame(403, $response->getStatusCode());
        }
    }

    public function test_revisions_follow_edits_order_switches_and_deletions(): void
    {
        $first = self::FIRST;
        $this->save([$first, self::SECOND]);
        $saved = $this->read()['styles'];
        $this->assertNotSame($saved[0]['id'], $saved[1]['id']);
        $this->assertSame([$first + ['id' => $saved[0]['id']], self::SECOND + ['id' => $saved[1]['id']]], $saved);
        $initial = $this->asset('forum');
        $this->assertSame(".Header{height:13px}\n.Header{height:21px}", file_get_contents($initial));
        $this->assertSame('.Header{height:21px}', file_get_contents($this->asset('admin')));

        $first['source'] = '.Header { height: 36px; }';
        $this->save([$first, self::SECOND]);
        $edited = $this->asset('forum');
        $this->assertNotSame($initial, $edited);
        $this->assertFileDoesNotExist($initial);
        $this->assertSame(".Header{height:36px}\n.Header{height:21px}", file_get_contents($edited));

        $this->save([self::SECOND, $first]);
        $moved = $this->asset('forum');
        $this->assertNotSame($edited, $moved);
        $this->assertSame(".Header{height:21px}\n.Header{height:36px}", file_get_contents($moved));
        unlink($moved);
        $this->assertSame(".Header{height:21px}\n.Header{height:36px}", file_get_contents($this->asset('forum')));

        $first['enabled'] = false;
        $this->save([self::SECOND, $first]);
        $this->assertSame('.Header{height:21px}', file_get_contents($this->asset('forum')));
        $this->save([self::FIRST]);
        $this->assertSame('.Header{height:13px}', file_get_contents($this->asset('forum')));
        $this->assertNull($this->asset('admin'));
        $this->save([]);
        $this->assertNull($this->asset('forum'));
    }

    public function test_invalid_styles_leave_the_published_revision_intact(): void
    {
        $this->save([self::FIRST]);
        $before = $this->read();
        $path = $this->asset('forum');
        $bad = self::SECOND;
        foreach (['.broken {', '.x { color: @missing; }', '@import "other.less";', '.x { background: data-uri("file"); }'] as $source) {
            $bad['source'] = $source;
            $this->save([self::FIRST, $bad], 422);
            $bad['enabled'] = false;
        }
        $this->save([['enabled' => 'false'] + self::FIRST], 422);
        $this->assertSame($before, $this->read());
        $this->assertSame($path, $this->asset('forum'));
        $this->assertSame('.Header{height:13px}', file_get_contents($path));
    }

    public function test_compiler_reports_the_source_line_for_an_undefined_variable(): void
    {
        // The test extension manager resolves locales during enable, before applying the locale extender.
        $this->app()->getContainer()->make(LocaleManager::class)->addTranslations('en', __DIR__.'/../../locale/en.yml');
        $draft = self::FIRST;
        $draft['source'] = "// 主题色\n.Header {\n  color: @missing;\n}";
        $response = $this->send($this->request('PUT', self::API, [
            'authenticatedAs' => 1,
            'json' => ['styles' => [$draft], 'revision' => $this->read()['revision']],
        ]));

        $this->assertSame(422, $response->getStatusCode());
        $issue = json_decode((string) $response->getBody(), true)['errors'][0];
        $this->assertSame('/data/attributes/source', $issue['source']['pointer']);
        $this->assertStringContainsString('on line 3', $issue['detail']);
    }

    public function test_chinese_diagnostics_identify_dependencies_missing_from_a_separate_style(): void
    {
        $locales = $this->app()->getContainer()->make(LocaleManager::class);
        $locales->addTranslations('zh-Hans', __DIR__.'/../../locale/zh-Hans.yml');
        $locales->setLocale('zh-Hans');
        $first = self::FIRST;
        $first['source'] = '@gap: 12px; .spacing() { padding: @gap; }';
        $before = $this->read();

        foreach (['padding: @gap;' => '变量 @gap', '.spacing();' => '混入 .spacing'] as $rule => $expected) {
            $second = self::SECOND;
            $second['source'] = ".Header {\n  $rule\n}";
            $response = $this->send($this->request('PUT', self::API, [
                'authenticatedAs' => 1,
                'json' => ['styles' => [$first, $second], 'revision' => $before['revision']],
            ]));
            $this->assertSame(422, $response->getStatusCode());
            $detail = json_decode((string) $response->getBody(), true)['errors'][0]['detail'];
            $this->assertStringContainsString('“Override”编译失败', $detail);
            $this->assertStringContainsString('未定义 Less '.$expected.'，第 2 行', $detail);
        }
        $this->assertSame($before, $this->read());
    }

    public function test_cli_disables_both_frontends_and_rejects_a_stale_editor(): void
    {
        $this->save([self::SECOND, self::FIRST]);
        $before = $this->read();
        $this->assertNotNull($this->asset('admin'));
        $this->assertNotNull($this->asset('forum'));
        $this->runCommand(['command' => 'style-manager:disable']);
        $this->assertNull($this->asset('admin'));
        $this->assertNull($this->asset('forum'));
        $this->save([self::FIRST], 422, $before['revision']);
        $this->runCommand(['command' => 'style-manager:disable']);
        $this->assertSame([
            array_replace($before['styles'][0], ['enabled' => false]),
            array_replace($before['styles'][1], ['enabled' => false]),
        ], $this->read()['styles']);
        $this->save([self::FIRST]);
        $this->assertNotNull($this->asset('forum'));
    }

    private function read(): array
    {
        $response = $this->send($this->request('GET', self::API, ['authenticatedAs' => 1]));
        $this->assertSame(200, $response->getStatusCode(), (string) $response->getBody());

        return json_decode((string) $response->getBody(), true);
    }

    private function save(array $styles, int $expected = 200, ?string $revision = null): void
    {
        $response = $this->send($this->request('PUT', self::API, [
            'authenticatedAs' => 1,
            'json' => ['styles' => $styles, 'revision' => $revision ?? $this->read()['revision']],
        ]));
        $this->assertSame($expected, $response->getStatusCode(), (string) $response->getBody());
    }

    private function asset(string $target): ?string
    {
        $response = $this->send($this->request('GET', $target === 'admin' ? '/admin' : '/', ['authenticatedAs' => 1]));
        $this->assertSame(200, $response->getStatusCode());
        $html = (string) $response->getBody();
        $this->assertStringNotContainsString('Internal note', $html);
        if (!preg_match('~<link rel="stylesheet" href="[^"]*/assets/(style-manager/[^"?]+)"~', $html, $match)) {
            return null;
        }

        return $this->tmpDir().'/public/assets/'.$match[1];
    }
}

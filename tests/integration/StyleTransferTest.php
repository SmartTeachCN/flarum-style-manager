<?php

namespace SmartTeachCN\StyleManager\Tests\integration;

use Flarum\Testing\integration\RetrievesAuthorizedUsers;
use Flarum\Testing\integration\TestCase;
use Illuminate\Database\Events\QueryExecuted;
use SmartTeachCN\StyleManager\StyleManager;

class StyleTransferTest extends TestCase
{
    use RetrievesAuthorizedUsers;

    private const API = '/api/style-manager';
    private const STYLE = [
        'name' => 'Header', 'note' => '调色', 'target' => 'both', 'enabled' => true,
        'source' => "@gap: 12px;\r\n.Header { padding: @gap; width: 80%; }\r\n",
    ];
    private const OFF = ['name' => 'Header', 'note' => '', 'target' => 'admin', 'enabled' => false, 'source' => '.Header { margin: 1px; }'];
    private const DOCUMENT = ['format' => 'smartteachcn-style-manager', 'schemaVersion' => 1, 'styles' => [self::STYLE, self::OFF]];

    protected function setUp(): void
    {
        parent::setUp();
        $this->extension('smartteachcn-style-manager');
        $this->config('debug', false);
    }

    public function test_only_admins_can_export_preview_or_import(): void
    {
        $this->prepareDatabase(['users' => [$this->normalUser()]]);
        foreach ([[], ['authenticatedAs' => 2]] as $options) {
            foreach ([['GET', '/export'], ['POST', '/import']] as [$method, $path]) {
                $request = $this->request($method, self::API.$path, $options);
                if ($method === 'POST' && !$options) {
                    $request = $this->requestWithCsrfToken($request);
                }
                $response = $this->send($request);
                $this->assertContains($response->getStatusCode(), [401, 403]);
            }
        }
    }

    public function test_legacy_styles_keep_their_ids_on_edit_and_reorder_without_a_read_side_effect(): void
    {
        $raw = json_encode(self::DOCUMENT['styles']);
        $this->database()->table('style_manager')->update(['styles' => $raw]);
        $collection = $this->api('GET');
        $this->assertSame($collection, $this->api('GET'));
        $this->assertSame($raw, $this->database()->table('style_manager')->value('styles'));
        $collection['styles'] = array_reverse($collection['styles']);
        $collection['styles'][0]['name'] = 'Renamed';
        $saved = $this->api('PUT', '', $collection);
        $this->assertSame($collection['styles'], $saved['styles']);
        $this->assertSame($saved, $this->api('GET'));
        $duplicate = $saved;
        $duplicate['styles'][0]['id'] = $duplicate['styles'][1]['id'];
        $this->api('PUT', '', $duplicate, 422);
        $this->assertSame($saved, $this->api('GET'));
    }

    public function test_single_export_disabled_append_and_explicit_replacement_round_trip(): void
    {
        $original = $this->seed();
        $this->assertSame(self::DOCUMENT, $this->api('GET', '/export'));
        $id = $original['styles'][0]['id'];
        $single = $this->api('GET', '/export', [], 200, ['id' => $id]);
        $this->assertSame([self::STYLE], $single['styles']);
        $this->api('GET', '/export', [], 422, ['id' => 'missing']);
        $this->api('GET', '/export', [], 422, ['id' => [$id]]);

        $request = ['revision' => $original['revision'], 'document' => json_encode($single)];
        $preview = $this->api('POST', '/import', ['dryRun' => true] + $request);
        $this->assertSame($original, $this->api('GET'));
        $this->assertFalse($preview['styles'][2]['enabled']);
        $appended = $this->api('POST', '/import', $request);
        $this->assertSame($original['styles'], array_slice($appended['styles'], 0, 2));
        $this->assertFalse($appended['styles'][2]['enabled']);
        $this->assertNotSame($id, $appended['styles'][2]['id']);
        $this->api('POST', '/import', $request, 422);
        $this->assertSame($appended, $this->api('GET'));

        $replace = [
            'revision' => $appended['revision'], 'mode' => 'replace', 'preserveEnabled' => true,
            'document' => json_encode(self::DOCUMENT),
        ];
        $this->api('POST', '/import', $replace, 422);
        $this->api('POST', '/import', ['confirmReplace' => 'true'] + $replace, 422);
        $this->assertSame($appended, $this->api('GET'));
        $this->api('POST', '/import', ['confirmReplace' => true] + $replace);
        $this->assertSame(self::DOCUMENT, $this->api('GET', '/export'));
        $this->assertNotContains($id, array_column($this->api('GET')['styles'], 'id'));
    }

    public function test_failed_import_and_preview_preserve_both_published_assets_and_database_row(): void
    {
        $collection = $this->seed();
        $before = (array) $this->database()->table('style_manager')->first();
        $paths = [];
        foreach (['forum' => '/', 'admin' => '/admin'] as $target => $path) {
            $response = $this->send($this->request('GET', $path, ['authenticatedAs' => 1]));
            $this->assertSame(200, $response->getStatusCode());
            $file = $this->tmpDir().'/public/assets/style-manager/'.$target.'-'.$before['revision'].'.css';
            $paths[$file] = file_get_contents($file);
        }
        $request = [
            'revision' => $collection['revision'], 'document' => json_encode(self::DOCUMENT),
            'mode' => 'replace', 'confirmReplace' => true,
        ];
        $bad = self::DOCUMENT;
        $bad['styles'][1]['source'] = '.broken {';
        foreach ([
            ['document' => '{'], ['document' => json_encode($bad)], ['document' => json_encode($bad), 'dryRun' => true],
            ['mode' => 'remove'], ['preserveEnabled' => 'false'], ['dryRun' => 1], ['revision' => 'stale'],
        ] as $override) {
            $this->api('POST', '/import', $override + $request, 422);
        }
        $this->api('POST', '/import', ['dryRun' => true, 'confirmReplace' => false] + $request);

        // Simulate failure after the SQL UPDATE but before the transaction commits.
        $this->database()->listen(function (QueryExecuted $query) {
            if (preg_match('/^update .*style_manager/i', $query->sql)) {
                throw new \RuntimeException('interrupted write');
            }
        });
        try {
            $this->app()->getContainer()->make(StyleManager::class)->import($before['revision'], $request['document'], 'replace', false, false);
            $this->fail('Expected write interruption');
        } catch (\RuntimeException $error) {
            $this->assertSame('interrupted write', $error->getMessage());
        }
        $this->assertSame($before, (array) $this->database()->table('style_manager')->first());
        foreach ($paths as $file => $contents) {
            $this->assertSame($contents, file_get_contents($file));
        }
    }

    private function seed(): array
    {
        return $this->api('PUT', '', ['revision' => $this->api('GET')['revision'], 'styles' => self::DOCUMENT['styles']]);
    }

    private function api(string $method, string $path = '', array $body = [], int $status = 200, array $query = []): array
    {
        $request = $this->request($method, self::API.$path, ['authenticatedAs' => 1, 'json' => $body]);
        $response = $this->send($request->withQueryParams($query));
        $this->assertSame($status, $response->getStatusCode(), (string) $response->getBody());
        if ($status === 200) {
            $this->assertStringContainsString('no-store', $response->getHeaderLine('Cache-Control'));
        }

        return json_decode((string) $response->getBody(), true, 512, JSON_THROW_ON_ERROR);
    }
}

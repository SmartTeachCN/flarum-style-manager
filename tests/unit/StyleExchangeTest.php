<?php

namespace SmartTeachCN\StyleManager\Tests\unit;

use Flarum\Foundation\ValidationException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use SmartTeachCN\StyleManager\StyleExchange;
use Symfony\Component\Translation\Translator;

class StyleExchangeTest extends TestCase
{
    private const STYLE = [
        'name' => '主题', 'note' => 'For admins', 'enabled' => true, 'target' => 'both',
        'source' => "// spacing\r\n\t.Header { width: 90%; }\r\n",
    ];
    private const DOCUMENT = ['format' => 'smartteachcn-style-manager', 'schemaVersion' => 1, 'styles' => [self::STYLE]];

    public function test_document_preserves_order_and_exact_source_without_local_metadata(): void
    {
        $exchange = new StyleExchange(new Translator('en'));
        $disabled = ['enabled' => false, 'note' => '', 'target' => 'admin'] + self::STYLE;
        $document = $exchange->document([
            self::STYLE + ['id' => 'local', 'forum_css' => 'compiled', 'revision' => 'secret'],
            $disabled,
        ]);
        $this->assertSame(array_replace(self::DOCUMENT, ['styles' => [self::STYLE, $disabled]]), $document);
        $json = json_encode($document, JSON_THROW_ON_ERROR);
        $this->assertSame([self::STYLE, $disabled], $exchange->decode($json, true));
        $this->assertSame([array_replace(self::STYLE, ['enabled' => false]), $disabled], $exchange->decode($json, false));
    }

    #[DataProvider('invalidDocuments')]
    public function test_rejects_malformed_and_nonportable_data_before_applying_defaults(string $json): void
    {
        $this->expectException(ValidationException::class);
        (new StyleExchange(new Translator('en')))->decode($json, false);
    }

    public static function invalidDocuments(): iterable
    {
        yield 'truncated' => ['{'];
        yield 'invalid UTF-8' => ["\xff"];
        yield 'bare list' => ['[]'];
        foreach ([
            'wrong format' => ['format' => 'other'],
            'future version' => ['schemaVersion' => 2],
            'string version' => ['schemaVersion' => '1'],
            'revision' => ['revision' => 'local'],
            'object instead of empty array' => ['styles' => (object) []],
            'scalar entry' => ['styles' => [42]],
            'missing note' => ['styles' => [array_diff_key(self::STYLE, ['note' => true])]],
        ] as $case => $override) {
            yield $case => [json_encode($override + self::DOCUMENT)];
        }
        foreach (['id' => 'external', 'source' => " \n", 'target' => 'all', 'enabled' => 'false', 'note' => null, 'name' => 42] as $field => $value) {
            yield $field => [json_encode(['styles' => [[$field => $value] + self::STYLE]] + self::DOCUMENT)];
        }
    }
}

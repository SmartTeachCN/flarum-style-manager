<?php

namespace SmartTeachCN\StyleManager;

use Flarum\Foundation\ValidationException;
use Less_Exception_Chunk;
use Less_Exception_Compiler;
use Less_Parser;
use Symfony\Contracts\Translation\TranslatorInterface;
use Throwable;

class StyleCompiler
{
    private $translator;

    public function __construct(TranslatorInterface $translator)
    {
        $this->translator = $translator;
    }

    public function compile(array $styles): array
    {
        $output = ['forum' => [], 'admin' => []];

        foreach ($styles as $style) {
            if (!is_array($style) || !StyleExchange::isValid($style)) {
                throw new ValidationException(['styles' => $this->translator->trans('smartteachcn-style-manager.api.invalid')]);
            }

            // Less.php's data-uri function and imports can read server files.
            if (preg_match('/\bdata-?uri\(/i', $style['source'])) {
                throw new ValidationException(['source' => $this->translator->trans('smartteachcn-style-manager.api.files')]);
            }

            try {
                $parser = new Less_Parser([
                    'compress' => true,
                    'import_callback' => function () {
                        throw new \InvalidArgumentException($this->translator->trans('smartteachcn-style-manager.api.files'));
                    },
                ]);
                $parser->parse($style['source']);
                $css = $parser->getCss();
            } catch (Throwable $error) {
                $message = $this->translator->trans('smartteachcn-style-manager.api.compilation', [
                    '{name}' => $style['name'],
                    '{error}' => $this->diagnostic($error, $style['source']),
                ]);
                // Flarum 1.x runs decodeURI on API error details, including CSS percentages.
                throw new ValidationException(['source' => str_replace('%', '%25', $message)]);
            }

            if (!$style['enabled'] || $css === '') {
                continue;
            }

            foreach (['forum', 'admin'] as $target) {
                if ($style['target'] === $target || $style['target'] === 'both') {
                    $output[$target][] = $css;
                }
            }
        }

        return [
            'forum_css' => $output['forum'] ? implode("\n", $output['forum']) : null,
            'admin_css' => $output['admin'] ? implode("\n", $output['admin']) : null,
        ];
    }

    private function diagnostic(Throwable $error, string $source): string
    {
        // Less.php has no locale catalogue. Keep unknown diagnostics and source excerpts intact.
        $detail = $error->getMessage();
        $prefix = 'smartteachcn-style-manager.api.';
        if ($error instanceof Less_Exception_Chunk) {
            $reasons = [
                'missing opening' => 'missing_open', 'missing closing' => 'missing_close',
                'unmatched' => 'unmatched', 'unescaped' => 'unescaped', 'Unexpected input' => 'unexpected',
            ];
            if (preg_match('/^ParseError: ([a-zA-Z ]+?)( `.*`)? in \S+ on line (\d+), column (\d+)(.*)$/s', $detail, $match)
                && isset($reasons[$match[1]])) {
                return $this->translator->trans($prefix.'error_location', [
                    '{error}' => $this->translator->trans($prefix.$reasons[$match[1]]).$match[2],
                    '{line}' => $match[3], '{column}' => $match[4],
                ]).$match[5];
            }
        }
        if (!$error instanceof Less_Exception_Compiler || !is_int($error->index) || $error->index < 0
            || $error->index > strlen($source) || preg_match('/ on line \d+, column \d+/', $detail)) {
            return $detail;
        }

        if (preg_match('/^variable (\S+) is undefined in file /', $detail, $match)) {
            $detail = $this->translator->trans($prefix.'undefined_variable', ['{symbol}' => $match[1]]);
        } elseif (preg_match('/^(.+) is undefined in /', $detail, $match)) {
            $detail = $this->translator->trans($prefix.'undefined_mixin', ['{symbol}' => $match[1]]);
        }

        // For in-memory sources Less.php may only give a byte offset.
        return $this->translator->trans($prefix.'error_line', [
            '{error}' => $detail,
            '{line}' => 1 + substr_count($source, "\n", 0, $error->index),
        ]);
    }
}

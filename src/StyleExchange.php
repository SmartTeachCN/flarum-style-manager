<?php

namespace SmartTeachCN\StyleManager;

use Flarum\Foundation\ValidationException;
use JsonException;
use Symfony\Contracts\Translation\TranslatorInterface;

class StyleExchange
{
    private const FORMAT = 'smartteachcn-style-manager';
    private const VERSION = 1;
    private const FIELDS = ['name', 'note', 'target', 'enabled', 'source'];

    private $translator;

    public function __construct(TranslatorInterface $translator)
    {
        $this->translator = $translator;
    }

    public function document(array $styles): array
    {
        $fields = array_flip(self::FIELDS);
        $items = [];
        foreach ($styles as $style) {
            $items[] = array_intersect_key($style, $fields);
        }

        return ['format' => self::FORMAT, 'schemaVersion' => self::VERSION, 'styles' => $items];
    }

    public function decode(string $json, bool $preserveEnabled): array
    {
        try {
            // Keep objects distinct from arrays, including {} versus [] for a replacement.
            $document = json_decode($json, false, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException $error) {
            throw new ValidationException(['styles' => $this->translator->trans('smartteachcn-style-manager.api.json')]);
        }

        if (!is_object($document) || ($document->format ?? null) !== self::FORMAT
            || ($document->schemaVersion ?? null) !== self::VERSION) {
            throw new ValidationException(['styles' => $this->translator->trans('smartteachcn-style-manager.api.format')]);
        }
        if (count((array) $document) !== 3 || !is_array($document->styles ?? null)) {
            throw new ValidationException(['styles' => $this->translator->trans('smartteachcn-style-manager.api.structure')]);
        }

        $styles = [];
        foreach ($document->styles as $index => $entry) {
            $style = (array) $entry;
            if (!is_object($entry) || count($style) !== count(self::FIELDS) || !self::isValid($style)) {
                throw new ValidationException(['styles' => $this->translator->trans('smartteachcn-style-manager.api.entry', [
                    '{position}' => $index + 1,
                ])]);
            }
            $style['enabled'] = $preserveEnabled && $style['enabled'];
            $styles[] = $style;
        }

        return $styles;
    }

    public static function isValid(array $style): bool
    {
        return is_string($style['name'] ?? null) && trim($style['name']) !== ''
            && is_string($style['note'] ?? null) && is_string($style['source'] ?? null) && trim($style['source']) !== ''
            && is_bool($style['enabled'] ?? null) && in_array($style['target'] ?? null, ['forum', 'admin', 'both'], true);
    }
}

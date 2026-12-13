<?php

namespace SmartTeachCN\StyleManager;

use Flarum\Foundation\ValidationException;
use Flarum\Locale\LocaleManager;

class StyleManager
{
    private $repository;
    private $compiler;
    private $exchange;
    private $translator;

    public function __construct(StyleRepository $repository, StyleCompiler $compiler, StyleExchange $exchange, LocaleManager $locales)
    {
        $this->repository = $repository;
        $this->compiler = $compiler;
        $this->exchange = $exchange;
        $this->translator = $locales->getTranslator();
    }

    public function read(): array
    {
        if (!$this->repository->isInitialized()) {
            throw $this->invalid('migration_required');
        }

        return $this->repository->read();
    }

    public function save(array $collection): array
    {
        $current = $this->read();
        if (!is_string($collection['revision'] ?? null) || !is_array($collection['styles'] ?? null)) {
            throw $this->invalid('invalid');
        }
        if ($collection['revision'] !== $current['revision']) {
            throw $this->invalid('conflict');
        }

        $existing = array_fill_keys(array_column($current['styles'], 'id'), true);
        $styles = [];
        foreach ($collection['styles'] as $style) {
            if (!is_array($style)) {
                throw $this->invalid('invalid');
            }
            if (array_key_exists('id', $style)) {
                if (!is_string($style['id']) || !isset($existing[$style['id']])) {
                    throw $this->invalid('id');
                }
                unset($existing[$style['id']]);
            } else {
                $style['id'] = bin2hex(random_bytes(8));
            }
            $styles[] = $style;
        }

        return $this->publish($current['revision'], $styles, false);
    }

    public function show(string $id): array
    {
        $styles = $this->read()['styles'];
        $index = $this->index($styles, $id);

        return ['position' => $index + 1] + $styles[$index];
    }

    public function validate(?string $id): array
    {
        $styles = $this->select($id);
        $this->compiler->compile($styles);

        return $styles;
    }

    public function export(?string $id): array
    {
        return $this->exchange->document($this->select($id));
    }

    public function import(string $revision, string $json, string $mode, bool $preserveEnabled, bool $dryRun): array
    {
        $current = $this->read();
        if ($revision !== $current['revision']) {
            throw $this->invalid('conflict');
        }
        if (!in_array($mode, ['append', 'replace'], true)) {
            throw $this->invalid('options');
        }

        $styles = $mode === 'append' ? $current['styles'] : [];
        foreach ($this->exchange->decode($json, $preserveEnabled) as $style) {
            $style['id'] = bin2hex(random_bytes(8));
            $styles[] = $style;
        }

        return $this->publish($revision, $styles, $dryRun);
    }

    public function setEnabled(?string $id, bool $enabled, bool $dryRun): array
    {
        $collection = $this->read();
        if ($id === null) {
            foreach ($collection['styles'] as $index => $style) {
                $collection['styles'][$index]['enabled'] = $enabled;
            }
            // Emergency recovery must work even if a stored source no longer compiles.
            if (!$enabled) {
                return $dryRun ? $collection : $this->repository->publish($collection['revision'], $collection['styles'], [
                    'forum_css' => null,
                    'admin_css' => null,
                ]);
            }
        } else {
            $index = $this->index($collection['styles'], $id);
            $collection['styles'][$index]['enabled'] = $enabled;
        }

        return $this->publish($collection['revision'], $collection['styles'], $dryRun);
    }

    public function move(string $id, int $position, bool $dryRun): array
    {
        ['revision' => $revision, 'styles' => $styles] = $this->read();
        $index = $this->index($styles, $id);
        if ($position < 1 || $position > count($styles)) {
            throw $this->invalid('position');
        }
        $moved = array_splice($styles, $index, 1);
        array_splice($styles, $position - 1, 0, $moved);

        return $this->publish($revision, $styles, $dryRun);
    }

    public function delete(string $id, bool $dryRun, callable $confirm): array
    {
        ['revision' => $revision, 'styles' => $styles] = $this->read();
        $index = $this->index($styles, $id);
        if (!$dryRun) {
            $confirm();
        }
        array_splice($styles, $index, 1);

        return $this->publish($revision, $styles, $dryRun);
    }

    private function select(?string $id): array
    {
        $styles = $this->read()['styles'];

        return $id === null ? $styles : [$styles[$this->index($styles, $id)]];
    }

    private function index(array $styles, string $id): int
    {
        foreach ($styles as $index => $style) {
            if ($style['id'] === $id) {
                return $index;
            }
        }

        throw $this->invalid('id');
    }

    private function publish(string $revision, array $styles, bool $dryRun): array
    {
        $compiled = $this->compiler->compile($styles);

        return $dryRun ? compact('revision', 'styles') : $this->repository->publish($revision, $styles, $compiled);
    }

    private function invalid(string $key): ValidationException
    {
        return new ValidationException(['styles' => $this->translator->trans('smartteachcn-style-manager.api.'.$key)]);
    }
}

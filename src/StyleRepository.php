<?php

namespace SmartTeachCN\StyleManager;

use Flarum\Foundation\ValidationException;
use Illuminate\Database\ConnectionInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

class StyleRepository
{
    private $db;
    private $assets;
    private $translator;

    public function __construct(ConnectionInterface $db, StyleAssets $assets, TranslatorInterface $translator)
    {
        $this->db = $db;
        $this->assets = $assets;
        $this->translator = $translator;
    }

    public function isInitialized(): bool
    {
        return $this->db->getSchemaBuilder()->hasColumns('style_manager', ['revision', 'styles', 'forum_css', 'admin_css'])
            && $this->db->table('style_manager')->exists();
    }

    public function read(): array
    {
        $row = $this->db->table('style_manager')->first(['revision', 'styles']);

        $styles = json_decode($row->styles, true, 512, JSON_THROW_ON_ERROR);
        foreach ($styles as $index => $style) {
            // Legacy rows acquire stable IDs without mutating storage on reads or previews.
            if (!isset($style['id'])) {
                $styles[$index]['id'] = substr(hash('sha256', $row->revision.':'.$index), 0, 16);
            }
        }

        return ['revision' => $row->revision, 'styles' => $styles];
    }

    public function publish(string $revision, array $styles, array $compiled): array
    {
        $next = bin2hex(random_bytes(16));
        $payload = [
            'revision' => $next,
            'styles' => json_encode($styles, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
        ] + $compiled;

        // Compare and swap the collection and both CSS outputs in one transaction.
        $this->db->transaction(function () use ($revision, $payload) {
            if (!$this->db->table('style_manager')->where('revision', $revision)->update($payload)) {
                throw new ValidationException(['styles' => $this->translator->trans('smartteachcn-style-manager.api.conflict')]);
            }
        });

        $this->assets->forget($revision);

        return ['revision' => $next, 'styles' => $styles];
    }
}

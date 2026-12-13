<?php

namespace SmartTeachCN\StyleManager;

use Flarum\Frontend\Document;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Database\QueryException;
use Psr\Log\LoggerInterface;

class StyleAssets
{
    private $db;
    private $logger;

    public function __construct(ConnectionInterface $db, LoggerInterface $logger)
    {
        $this->db = $db;
        $this->logger = $logger;
    }

    public function append(Document $document, string $target): void
    {
        $column = $target.'_css';
        try {
            $revision = $this->db->table('style_manager')->whereNotNull($column)->value('revision');
        } catch (QueryException $error) {
            // An enabled extension can be loaded before its table or new columns are migrated.
            // Keep the normal render path free of extra information_schema queries.
            if (in_array($error->getCode(), ['42S02', '42S22'], true)) {
                return;
            }

            throw $error;
        }

        if (!$revision) {
            return;
        }

        $path = $this->path($target, $revision);
        $disk = resolve('filesystem')->disk('flarum-assets');
        try {
            // Recover a missing asset from the saved CSS without evaluating Less on page loads.
            if (!$disk->exists($path)) {
                $css = $this->db->table('style_manager')->where('revision', $revision)->value($column);
                if ($css === null || !$disk->put($path, $css)) {
                    return;
                }
            }
            $document->css[] = $disk->url($path);
        } catch (\Exception $exception) {
            $this->logger->warning('Could not load managed CSS', ['exception' => $exception]);
        }
    }

    public function forget(string $revision): void
    {
        try {
            resolve('filesystem')->disk('flarum-assets')->delete([
                $this->path('forum', $revision),
                $this->path('admin', $revision),
            ]);
        } catch (\Exception $exception) {
            // Old URLs are already unreachable from new pages, even if storage is offline.
            $this->logger->warning('Could not remove old managed CSS', ['exception' => $exception]);
        }
    }

    private function path(string $target, string $revision): string
    {
        return "style-manager/$target-$revision.css";
    }
}

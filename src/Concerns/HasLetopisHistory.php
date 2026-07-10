<?php

namespace Letopis\Laravel\Concerns;

use Letopis\Laravel\LetopisManager;
use Letopis\Laravel\Observers\LetopisObserver;

/**
 * Add this trait to an Eloquent model to automatically record its changes in Letopis.
 *
 * Override any of the letopis*() methods in your model to customise behaviour.
 *
 * Example:
 *
 *   class Deal extends Model
 *   {
 *       use HasLetopisHistory;
 *
 *       public function letopisCollection(): string { return 'crm.deals'; }
 *       public function letopisAuthorId(): ?string  { return auth()->id(); }
 *       public function letopisExclude(): array     { return ['updated_at']; }
 *   }
 */
trait HasLetopisHistory
{
    public static function bootHasLetopisHistory(): void
    {
        $observer = new LetopisObserver(app(LetopisManager::class), [
            'collection'   => fn(self $m) => $m->letopisCollection(),
            'entity_id'    => fn(self $m) => $m->letopisEntityId(),
            'source'       => fn(self $m) => $m->letopisSource(),
            'author_id'    => fn(self $m) => $m->letopisAuthorId(),
            'mode'         => fn(self $m) => $m->letopisMode(),
            'exclude'      => fn(self $m) => $m->letopisExclude(),
            'meta'         => fn(self $m) => $m->letopisMeta(),
            'events'       => fn(self $m) => $m->letopisEvents(),
            'after_commit' => true,
        ]);

        LetopisObserver::register(static::class, $observer);
    }

    // -------------------------------------------------------------------------
    // Default implementations — override in your model as needed
    // -------------------------------------------------------------------------

    /**
     * Letopis collection name. Defaults to the model's database table name.
     */
    public function letopisCollection(): string
    {
        return $this->getTable();
    }

    /**
     * Entity ID sent to Letopis. Defaults to the model's primary key.
     */
    public function letopisEntityId(): string
    {
        return (string) $this->getKey();
    }

    /**
     * Source identifier for this model's events.
     * Return null to fall back to the global 'source' config value.
     */
    public function letopisSource(): ?string
    {
        return null;
    }

    /**
     * Author ID to attach to each event.
     * Common implementation: return (string) auth()->id();
     */
    public function letopisAuthorId(): ?string
    {
        return null;
    }

    /**
     * Reliability mode for this model: 'strict' | 'durable' | 'fast' | null.
     * null = use the SDK default_mode from config.
     */
    public function letopisMode(): ?string
    {
        return null;
    }

    /**
     * Attribute names to exclude from change recording.
     * Tip: add 'updated_at', 'created_at' if you don't need them in history.
     */
    public function letopisExclude(): array
    {
        return [];
    }

    /**
     * Extra metadata to attach to every event from this model.
     */
    public function letopisMeta(): array
    {
        return [];
    }

    /**
     * Which Eloquent events to observe: 'created', 'updated', 'deleted'.
     * Return a subset to skip recording certain lifecycle events.
     */
    public function letopisEvents(): array
    {
        return ['created', 'updated', 'deleted'];
    }
}

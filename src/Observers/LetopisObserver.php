<?php

namespace Letopis\Laravel\Observers;

use Illuminate\Database\Eloquent\Model;
use Letopis\Laravel\Data\Change;
use Letopis\Laravel\LetopisManager;
use Letopis\Laravel\PendingIngest;

class LetopisObserver
{
    /**
     * When true, the observer fires after the enclosing DB transaction commits.
     * Prevents recording changes that were ultimately rolled back.
     */
    public bool $afterCommit = true;

    public function __construct(
        private readonly LetopisManager $manager,
        private readonly array $config,
    ) {
        $this->afterCommit = (bool) ($config['after_commit'] ?? true);
    }

    /**
     * Wire created/updated/deleted listeners for $modelClass straight to this
     * observer instance.
     *
     * Not done via Model::observe(): that method keeps only the observer's
     * class name and re-resolves it through the container on every event,
     * which loses the per-model $config closures built by the caller (and
     * fails outright, since LetopisObserver's constructor isn't
     * container-resolvable). Registering closures instead preserves the
     * instance and lets us replicate Laravel's own after-commit deferral.
     */
    public static function register(string $modelClass, self $observer): void
    {
        foreach (['created', 'updated', 'deleted'] as $event) {
            $modelClass::$event(function (Model $model) use ($observer, $event) {
                $observer->handle($event, $model);
            });
        }
    }

    /**
     * Run (or defer until the enclosing transaction commits) one lifecycle hook.
     */
    public function handle(string $event, Model $model): void
    {
        $run = fn () => $this->$event($model);

        if ($this->afterCommit && app()->bound('db.transactions')) {
            app('db.transactions')->addCallback($run);
            return;
        }

        $run();
    }

    // -------------------------------------------------------------------------
    // Eloquent event hooks
    // -------------------------------------------------------------------------

    public function created(Model $model): void
    {
        if (!$this->observes($model, 'created')) {
            return;
        }

        $this->attempt('created', $model, function () use ($model) {
            $this->buildIngest($model)
                ->op('create')
                ->state($this->resolveState($model));
        });
    }

    public function updated(Model $model): void
    {
        if (!$this->observes($model, 'updated')) {
            return;
        }

        $changes = $this->resolveChanges($model);
        if (empty($changes)) {
            return;
        }

        $this->attempt('updated', $model, function () use ($model, $changes) {
            $this->buildIngest($model)->diff($changes);
        });
    }

    public function deleted(Model $model): void
    {
        if (!$this->observes($model, 'deleted')) {
            return;
        }

        // Skip soft-delete updates — they fire as 'updated' with deleted_at set.
        // Only record a true hard delete here.
        if ($this->isSoftDelete($model)) {
            return;
        }

        $this->attempt('deleted', $model, function () use ($model) {
            $this->buildIngest($model)->delete();
        });
    }

    // -------------------------------------------------------------------------
    // Internal: resolve config values
    // -------------------------------------------------------------------------

    private function observes(Model $model, string $event): bool
    {
        $events = $this->resolve($this->config['events'] ?? ['created', 'updated', 'deleted'], $model);
        return in_array($event, (array) $events, true);
    }

    private function buildIngest(Model $model): PendingIngest
    {
        $collection = (string) $this->resolve($this->config['collection'], $model);
        $entityId   = $this->resolveEntityId($model);

        $ingest = $this->manager->ingest($collection, $entityId);

        $authorId = $this->resolve($this->config['author_id'] ?? null, $model);
        if ($authorId !== null) {
            $ingest->authorId((string) $authorId);
        }

        $source = $this->resolve($this->config['source'] ?? null, $model);
        if ($source !== null) {
            $ingest->source((string) $source);
        }

        $mode = $this->resolve($this->config['mode'] ?? null, $model);
        if ($mode !== null) {
            match ($mode) {
                'strict'  => $ingest->strict(),
                'durable' => $ingest->durable(),
                'fast'    => $ingest->fast(),
                default   => null,
            };
        }

        $meta = (array) $this->resolve($this->config['meta'] ?? [], $model);
        if (!empty($meta)) {
            $ingest->meta($meta);
        }

        return $ingest;
    }

    private function resolveEntityId(Model $model): string
    {
        $spec = $this->config['entity_id'] ?? null;

        if ($spec === null) {
            return (string) $model->getKey();
        }
        if (is_callable($spec)) {
            return (string) $spec($model);
        }
        // treat as attribute name
        return (string) $model->getAttribute($spec);
    }

    private function resolveState(Model $model): array
    {
        $exclude = (array) $this->resolve($this->config['exclude'] ?? [], $model);

        // Run values through model casting for consistent types
        return collect($model->getAttributes())
            ->keys()
            ->reject(fn($key) => in_array($key, $exclude, true))
            ->mapWithKeys(fn($key) => [$key => $model->getAttribute($key)])
            ->toArray();
    }

    private function resolveChanges(Model $model): array
    {
        $exclude = (array) $this->resolve($this->config['exclude'] ?? [], $model);
        $result  = [];

        foreach (array_keys($model->getChanges()) as $field) {
            if (in_array($field, $exclude, true)) {
                continue;
            }
            $result[] = Change::change(
                $field,
                $model->getOriginal($field),
                $model->getAttribute($field),   // cast value
            );
        }

        return $result;
    }

    private function resolve(mixed $value, Model $model): mixed
    {
        return is_callable($value) ? $value($model) : $value;
    }

    private function isSoftDelete(Model $model): bool
    {
        // SoftDeletes trait sets deleted_at on the model but doesn't hard-delete it
        return method_exists($model, 'isForceDeleting') && !$model->isForceDeleting()
            && method_exists($model, 'getDeletedAtColumn');
    }

    // -------------------------------------------------------------------------
    // Internal: error isolation
    // -------------------------------------------------------------------------

    private function attempt(string $event, Model $model, \Closure $fn): void
    {
        try {
            $fn();
        } catch (\Throwable $e) {
            // History recording must never break the original DB write.
            logger()->error('Letopis observer failed to record event', [
                'letopis_event' => $event,
                'model'         => get_class($model),
                'model_id'      => $model->getKey(),
                'error'         => $e->getMessage(),
            ]);
        }
    }
}

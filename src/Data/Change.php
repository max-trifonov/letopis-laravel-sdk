<?php

namespace Letopis\Laravel\Data;

readonly class Change
{
    public function __construct(
        public string $path,
        public string $op,       // add | change | remove
        public mixed $old = null,
        public mixed $new = null,
    ) {}

    public static function add(string $path, mixed $new): self
    {
        return new self(path: $path, op: 'add', new: $new);
    }

    public static function change(string $path, mixed $old, mixed $new): self
    {
        return new self(path: $path, op: 'change', old: $old, new: $new);
    }

    public static function remove(string $path, mixed $old): self
    {
        return new self(path: $path, op: 'remove', old: $old);
    }

    public function toArray(): array
    {
        $data = ['path' => $this->path, 'op' => $this->op];
        if ($this->old !== null) $data['old'] = $this->old;
        if ($this->new !== null) $data['new'] = $this->new;
        return $data;
    }
}

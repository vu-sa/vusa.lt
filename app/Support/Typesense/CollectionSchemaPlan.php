<?php

namespace App\Support\Typesense;

final readonly class CollectionSchemaPlan
{
    /**
     * @param  array<string, array<string, mixed>>  $changed
     * @param  array<string, array<string, mixed>>  $added
     * @param  array<string, array<string, mixed>>  $removed
     */
    public function __construct(
        public bool $create = false,
        public ?string $recreateReason = null,
        public array $changed = [],
        public array $added = [],
        public array $removed = [],
    ) {}

    public function isUnchanged(): bool
    {
        return ! $this->create && $this->recreateReason === null
            && $this->changed === [] && $this->added === [] && $this->removed === [];
    }

    public function describe(): string
    {
        if ($this->create) {
            return 'create collection';
        }

        if ($this->recreateReason !== null) {
            return 'recreate collection ('.$this->recreateReason.')';
        }

        $changes = [];
        foreach (['change' => $this->changed, 'add' => $this->added, 'remove' => $this->removed] as $action => $fields) {
            if ($fields !== []) {
                $changes[] = $action.' '.implode(', ', array_keys($fields));
            }
        }

        return $changes === [] ? 'schema unchanged' : implode('; ', $changes);
    }
}

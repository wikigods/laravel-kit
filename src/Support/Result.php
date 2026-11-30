<?php

namespace Wikigods\LaravelKit\Support;

enum Result: string
{
    case Created = 'creado';
    case Installed = 'instalado';
    case Removed = 'eliminado';
    case Updated = 'actualizado';
    case Overwritten = 'sobrescrito';
    case Skipped = 'ya existe';
    case Unchanged = 'sin cambios';

    public function icon(): string
    {
        return $this->changed() ? '✔' : '⏭';
    }

    public function changed(): bool
    {
        return ! in_array($this, [self::Skipped, self::Unchanged], true);
    }

    /**
     * Updated when any of the partial results changed something.
     */
    public static function fromChanges(bool ...$changes): self
    {
        return in_array(true, $changes, true) ? self::Updated : self::Unchanged;
    }
}

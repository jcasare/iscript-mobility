<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * Adds an unguessable 26-char ULID column to a model and uses it as the
 * implicit route-bound key, so URLs never leak auto-increment ids. The
 * numeric id stays the primary key for internal joins and foreign keys.
 *
 * @phpstan-require-extends Model
 */
trait HasUlid
{
    public static function bootHasUlid(): void
    {
        static::creating(function (Model $model): void {
            /** @var string|null $existing */
            $existing = $model->getAttribute('ulid');
            if (empty($existing)) {
                $model->setAttribute('ulid', (string) Str::ulid());
            }
        });

        // replicate() copies all attributes by default, including ulid. A
        // cloned model needs its own identity, so clear it here and let the
        // creating hook above mint a fresh one on save.
        static::replicating(function (Model $model): void {
            $model->setAttribute('ulid', null);
        });
    }

    public function getRouteKeyName(): string
    {
        return 'ulid';
    }
}

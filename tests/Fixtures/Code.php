<?php

declare(strict_types=1);

namespace DH\AuditorFilament\Tests\Fixtures;

use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Database\Eloquent\Model;

/**
 * A model whose key is not stored as it is read (as a UUID in a binary column).
 *
 * @implements CastsAttributes<string, string>
 */
final class Code extends Model implements CastsAttributes
{
    public $incrementing = false;

    public $timestamps = false;

    protected $guarded = [];

    protected $keyType = 'string';

    protected $casts = ['id' => self::class];

    public function get(Model $model, string $key, mixed $value, array $attributes): string
    {
        if (!str_starts_with((string) $value, 'stored:')) {
            throw new \UnexpectedValueException('Not a stored key.');
        }

        return mb_substr((string) $value, 7);
    }

    public function set(Model $model, string $key, mixed $value, array $attributes): string
    {
        return 'stored:'.$value;
    }
}

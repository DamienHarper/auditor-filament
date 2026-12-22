<?php

declare(strict_types=1);

namespace DH\AuditorFilament\Tests\Fixtures;

use DH\Auditor\Attribute\Auditable;
use Illuminate\Database\Eloquent\Model;

#[Auditable]
final class Post extends Model
{
    protected $table = 'posts';

    protected $guarded = [];
}

<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * Who one part of the app is on for (see App\Admin\Flags).
 *
 * @property string $name
 * @property string $state everyone, team or nobody
 */
#[Fillable(['name', 'state'])]
final class FeatureFlag extends Model
{
    protected $primaryKey = 'name';

    protected $keyType = 'string';

    public $incrementing = false;
}

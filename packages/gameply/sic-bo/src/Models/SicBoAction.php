<?php

declare(strict_types=1);

namespace Gameply\SicBo\Models;

use Illuminate\Database\Eloquent\Model;

final class SicBoAction extends Model
{
    public $timestamps = false;

    protected $table = 'sic_bo_actions';

    protected $guarded = ['id'];
}

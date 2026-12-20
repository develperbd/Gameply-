<?php

declare(strict_types=1);

namespace Gameply\TeenPatti\Models;

use Illuminate\Database\Eloquent\Model;

final class TeenPattiAction extends Model
{
    public $timestamps = false;

    protected $table = 'teen_patti_actions';

    protected $guarded = ['id'];
}

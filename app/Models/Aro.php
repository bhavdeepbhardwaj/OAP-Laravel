<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Aro extends Model
{
    protected $table = 'aros';

    protected $primaryKey = 'id';

    public $timestamps = false;

    protected $fillable = [
        'parent_id',
        'model',
        'foreign_key',
        'alias',
        'lft',
        'rght',
    ];
}

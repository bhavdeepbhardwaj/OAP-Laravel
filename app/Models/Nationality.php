<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Nationality extends Model
{
    protected $table = 'nationalities';

    protected $primaryKey = 'id';

    public $timestamps = true;

    const CREATED_AT = 'created_on';
    const UPDATED_AT = 'modified_on';

    protected $fillable = [
        'nationality_name',
        'created_by_user_id',
        'modified_by_user_id',
    ];
}

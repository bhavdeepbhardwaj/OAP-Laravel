<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class UserGroup extends Model
{
    protected $table = 'groups';

    protected $primaryKey = 'id';

    public $timestamps = true;

    const CREATED_AT = 'created';
    const UPDATED_AT = 'modified';

    protected $fillable = [
        'name',
        'level',
        'dependency',
    ];

    public function users()
    {
        return $this->hasMany(User::class, 'group_id', 'id');
    }
}

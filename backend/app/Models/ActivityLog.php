<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ActivityLog extends Model
{
    protected $fillable = ['user_id', 'action', 'cible_type', 'cible_id', 'description'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}

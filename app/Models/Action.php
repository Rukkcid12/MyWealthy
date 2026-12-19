<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Action extends Model
{
    protected $fillable = [
        'code','description','is_mandatory','send_to_purchasing',
        'notify_requestor','notification','active'
    ];

    public function authorizedUsers() {
        return $this->belongsToMany(User::class)
            ->withPivot(['sequence','can_approve'])
            ->withTimestamps()
            ->orderBy('pivot_sequence');
    }
}
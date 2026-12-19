<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Regency extends Model
{
    public $incrementing = false;
    protected $keyType = 'string';
    protected $fillable = ['id', 'province_id', 'regency_name'];
    protected $guarded = [];
    
    public function districts()
    {
        return $this->hasMany(District::class);
    }
}

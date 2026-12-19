<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class District extends Model
{
    public $incrementing = false;
    protected $keyType = 'string';
    protected $fillable = ['id', 'regency_id', 'district_name'];
    protected $guarded = [];

    public function villages()
    {
        return $this->hasMany(Village::class);
    }
}

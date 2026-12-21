<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Province extends Model
{
    use HasFactory;

    protected $table = 'provinces';

    // 1. Matikan Auto Increment agar ID bisa kita isi manual (11, 12, dst)
    public $incrementing = false; 
    
    // 2. Tambahkan 'id' ke fillable agar bisa diisi saat Create/Seeding
    protected $fillable = [
        'id',   // <--- WAJIB ADA
        'province_name',
    ];
}
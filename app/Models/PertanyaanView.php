<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PertanyaanView extends Model
{
    protected $table = 'pertanyaan_views';

    public $timestamps = false;

    protected $fillable = [
        'pertanyaan_id',
        'mahasiswa_id',
        'periode_bulan',
    ];
}
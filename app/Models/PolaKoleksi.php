<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PolaKoleksi extends Model
{
    protected $table = 'pola_koleksi';
    protected $fillable = ['kelompok', 'ciri', 'jumlah_perpustakaan', 'catatan'];
}

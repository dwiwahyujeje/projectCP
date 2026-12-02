<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class VerifikasiLog extends Model
{
    protected $table = 'verifikasi_logs';
    protected $guarded = [];

    public function user() { return $this->belongsTo(User::class); }
}

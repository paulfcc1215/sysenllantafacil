<?php

namespace App\Models;

use App\Enums\DiaSemana;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LocalHorario extends Model
{
    protected $table = 'local_horarios';

    protected $fillable = ['local_id', 'dia', 'hora_apertura', 'hora_cierre'];

    protected $casts = [
        'dia' => DiaSemana::class,
    ];

    public function local(): BelongsTo
    {
        return $this->belongsTo(Local::class, 'local_id');
    }
}

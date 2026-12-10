<?php

namespace App\Models;

use App\Enums\TipoContacto;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LocalContacto extends Model
{
    protected $table = 'local_contactos';

    protected $fillable = ['local_id', 'tipo', 'valor', 'responsable'];

    protected $casts = [
        'tipo' => TipoContacto::class,
    ];

    public function local(): BelongsTo
    {
        return $this->belongsTo(Local::class, 'local_id');
    }
}

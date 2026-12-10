<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Models\Concerns\Auditable;

class Profile extends Model
{
    use Auditable;
    protected $fillable = ['user_id', 'document_number', 'phone', 'address', 'position'];
    
    public function user() { 
        return $this->belongsTo(User::class); 
    }

    public function auditLabel(): string
    {
        return 'Perfil de '.($this->user?->email ?? '#'.$this->user_id);
    }

}

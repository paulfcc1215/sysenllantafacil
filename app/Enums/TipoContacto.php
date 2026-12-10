<?php

namespace App\Enums;

enum TipoContacto: string
{
    case Telefono = 'telefono';
    case Correo = 'correo';
    case Whatsapp = 'whatsapp';
}

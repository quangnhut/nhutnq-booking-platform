<?php

namespace App\Enums;

enum BusinessVertical: string
{
    case Clinic = 'clinic';
    case Salon = 'salon';
    case Sports = 'sports';
    case Studio = 'studio';
    case Other = 'other';
}

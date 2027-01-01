<?php

namespace App\Enums;

enum ResourceType: string
{
    case Staff = 'staff';
    case Room = 'room';
    case Court = 'court';
    case Equipment = 'equipment';
}

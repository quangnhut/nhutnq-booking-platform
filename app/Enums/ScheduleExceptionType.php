<?php

namespace App\Enums;

/**
 * How one date differs from the weekly hours: a location is closed, or a resource is open longer.
 */
enum ScheduleExceptionType: string
{
    case Closed = 'closed';
    case Open = 'open';
}

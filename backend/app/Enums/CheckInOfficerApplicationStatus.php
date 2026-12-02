<?php

namespace App\Enums;

enum CheckInOfficerApplicationStatus: string
{
    case PENDING = 'PENDING';
    case APPROVED = 'APPROVED';
    case REJECTED = 'REJECTED';
    case DISABLED = 'DISABLED';
}

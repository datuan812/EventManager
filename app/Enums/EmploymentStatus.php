<?php

namespace App\Enums;

enum EmploymentStatus: string
{
    case Active = 'ACTIVE';
    case OnLeave = 'ON_LEAVE';
    case Left = 'LEFT';
}

<?php

namespace App\Enums;

enum EmployeeType: string
{
    case FullTime = 'FULL_TIME';
    case Seasonal = 'SEASONAL';
    case Contractor = 'CONTRACTOR';
}

<?php

namespace App\Models\Estoque\Enums;

enum EquipmentLoanStatus: int
{
    case Open = 0;
    case Returned = 1;
    case Overdue = 2;
    case PartiallyReturned = 3;
}

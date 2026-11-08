<?php

namespace App\Models\Estoque\Enums;

enum EquipmentLoanItemStatus: int
{
    case Loaned = 0;
    case Returned = 1;
    case PartiallyReturned = 2;
    case Lost = 3;
}

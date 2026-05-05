<?php

namespace App\Enums\Orders;

enum OrderStatus: string
{
    case New = 'new';
    case InProgress = 'in_progress';
    case Completed = 'completed';
    case Error = 'error';
}

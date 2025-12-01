<?php

namespace App\Enums;

enum HoldStatus: string
{
    case PENDING = 'pending';

    case COMPLETED = 'completed';

    case EXPIRED = 'expired';

    case CANCELLED = 'cancelled';
}

<?php

namespace App\Enums;

enum MessageSenderType: string
{
    case Customer = 'customer';
    case Staff = 'staff';
    case System = 'system';
}

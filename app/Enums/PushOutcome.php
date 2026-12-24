<?php

namespace App\Enums;

enum PushOutcome: string
{
    case Sent = 'sent';
    case Expired = 'expired';
    case Failed = 'failed';
}

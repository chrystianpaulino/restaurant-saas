<?php

namespace App\Enums;

enum TenantPlan: string
{
    case Starter = 'starter';
    case Professional = 'professional';
    case Enterprise = 'enterprise';
}

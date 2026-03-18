<?php

namespace App\Enums;

enum UserRole: string
{
    case MasterAdmin = 'master_admin';
    case TenantAdmin = 'tenant_admin';
    case Manager = 'manager';
    case Staff = 'staff';
}

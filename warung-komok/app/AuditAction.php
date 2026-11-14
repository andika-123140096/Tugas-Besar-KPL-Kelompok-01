<?php

namespace App;

enum AuditAction: string
{
    case OwnerSeeded = 'owner.seeded';
    case PasswordChanged = 'password.changed';
    case LoginFailed = 'login.failed';
}

<?php

namespace App;

enum AuditAction: string
{
    case OwnerSeeded = 'owner.seeded';
    case PasswordChanged = 'password.changed';
    case SessionRevoked = 'session.revoked';
    case SessionOthersRevoked = 'session.others_revoked';
    case LoginFailed = 'login.failed';
}

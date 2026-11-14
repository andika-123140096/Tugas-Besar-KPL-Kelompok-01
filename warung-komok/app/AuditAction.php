<?php

namespace App;

enum AuditAction: string
{
    case OwnerSeeded = 'owner.seeded';
    case PasswordChanged = 'password.changed';
    case SessionRevoked = 'session.revoked';
    case SessionOthersRevoked = 'session.others_revoked';
    case PasswordLinkIssued = 'password.link_issued';
    case PasswordReset = 'password.reset';
    case StaffCreated = 'staff.created';
    case CustomerBlocked = 'customer.blocked';
    case CustomerUnblocked = 'customer.unblocked';
    case StaffDeleted = 'staff.deleted';
    case LoginFailed = 'login.failed';
    case SettingsUpdated = 'settings.updated';
}

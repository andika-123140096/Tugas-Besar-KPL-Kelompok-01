<?php

namespace App;

enum AccountLockReason: string
{
    case Reset = 'reset';
    case Blocked = 'blocked';
}

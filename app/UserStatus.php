<?php

namespace App;

enum UserStatus: string
{
    case Active = 'Active';
    case Inactive = 'Inactive';
    case Pending = 'Pending';
    case Suspended = 'Suspended';
}

<?php

declare(strict_types=1);

namespace CommonSight\Model\Item;

/** What of a private person an advisory concerns (Q-IT-02); the order is the precedence of Q-IT-12. */
enum AdvisoryCategory: string
{
    case Mobile = 'mobile';
    case Browser = 'browser';
    case Computer = 'computer';
    case Network = 'network';
    case SmartHome = 'smarthome';
    case Payment = 'payment';
    case Accounts = 'accounts';
    case Apps = 'apps';
}

<?php

declare(strict_types=1);

namespace CommonSight\Application;

use CommonSight\Model\Notify\Outage;
use CommonSight\Model\Value\UtcInstant;

/** Something besides the sources that the operator is told about when it fails, with the same mails (F-20, F-23). */
interface OutageProbe
{
    /** The outage as of now, or null while it works. */
    public function outage(UtcInstant $now): ?Outage;
}

<?php

namespace App\Services;

class GoogleCalendarException extends \RuntimeException
{
    /** Codes that concern one calendar or event only; the rest of the run can go on. */
    private const ITEM_ERRORS = [400, 404, 409, 410, 412];

    /** Quota, credentials, network, Google being down: every further call would fail too. */
    public function stopsRun(): bool
    {
        return ! in_array($this->getCode(), self::ITEM_ERRORS, true);
    }
}

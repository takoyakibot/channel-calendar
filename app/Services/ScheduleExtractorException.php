<?php

namespace App\Services;

use RuntimeException;

/** A failure to read a schedule, with a message that can be shown to the person as is. */
class ScheduleExtractorException extends RuntimeException
{
}

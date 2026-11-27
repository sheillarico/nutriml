<?php

namespace App\Domain\Imports\Exceptions;

use RuntimeException;

/** Thrown for a row that cannot be imported. The message is shown in the error report. */
final class RowRejected extends RuntimeException
{
}

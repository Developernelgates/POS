<?php

namespace App\Exceptions;

use RuntimeException;

/** A rule was broken. The message is written for staff and shown on screen. */
class PosError extends RuntimeException {}

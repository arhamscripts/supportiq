<?php

namespace App\Services\Ai\Tools;

use InvalidArgumentException;

/**
 * The model called a tool with bad arguments. The message goes back to the
 * model so it can try again; it does not fail the draft.
 */
class InvalidToolArguments extends InvalidArgumentException {}

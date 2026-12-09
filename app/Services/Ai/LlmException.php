<?php

namespace App\Services\Ai;

use RuntimeException;

/**
 * The provider could not give a usable answer: not configured, unreachable,
 * an error status after retries, or a malformed response. Callers degrade
 * gracefully (FR-32, NFR-11).
 */
class LlmException extends RuntimeException {}

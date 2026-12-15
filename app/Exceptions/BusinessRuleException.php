<?php

namespace App\Exceptions;

use Illuminate\Validation\ValidationException;

/**
 * A domain rule was violated (e.g. booking an animal that is already sold).
 *
 * Extends ValidationException so it renders exactly like a 422 validation error:
 * {"message": "...", "errors": {"field": ["..."]}}; the frontend handles both the same way.
 * Throw with BusinessRuleException::withMessages(['status' => 'Ternak ini sudah terjual.']).
 */
class BusinessRuleException extends ValidationException {}

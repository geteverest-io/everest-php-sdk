<?php

namespace Everest\Api;

use Exception;

/**
 * Everest API Exception
 *
 * Exception thrown when API requests fail due to connection errors,
 * cURL failures, or other technical issues (not API-level errors).
 */
class EverestApiException extends Exception
{
}

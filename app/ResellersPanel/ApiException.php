<?php

namespace App\ResellersPanel;

use RuntimeException;

/** $code is the ResellersPanel error_code, or 0 when the API could not be reached. */
class ApiException extends RuntimeException {}

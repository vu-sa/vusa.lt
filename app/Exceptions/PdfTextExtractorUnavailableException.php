<?php

namespace App\Exceptions;

/**
 * Thrown when `pdftotext` is not installed on this machine; must never be recorded as `no_text`.
 */
class PdfTextExtractorUnavailableException extends \RuntimeException {}

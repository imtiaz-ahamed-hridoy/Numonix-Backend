<?php

namespace App\Services\LearningImport;

use RuntimeException;

/**
 * Thrown when a lesson import cannot even be examined - a corrupt zip, a zip
 * that breaks a hard safety limit, or a missing lesson file.
 *
 * Problems with the *content* of a valid zip are reported as ImportIssue
 * objects instead, so the admin sees them all at once on the preview screen.
 */
class ImportException extends RuntimeException
{
}

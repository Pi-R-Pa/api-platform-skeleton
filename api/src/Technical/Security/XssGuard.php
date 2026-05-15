<?php

declare(strict_types=1);

namespace App\Technical\Security;

use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;

final class XssGuard
{
    public function rejectHtml(string $value, string $field): string
    {
        // strip_tags() removes HTML/PHP tags but leaves the rest of the string
        // (including special characters like "@" in emails) untouched. The
        // previous HtmlSanitizer-based check entity-encoded "@" → "&#64;",
        // which made every legitimate email fail this guard.
        if (strip_tags($value) !== $value) {
            throw new BadRequestHttpException(sprintf('Invalid value for "%s": HTML content is not allowed.', $field));
        }

        return $value;
    }
}

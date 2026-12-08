<?php

namespace App\Services\Ai;

/**
 * Strips sensitive personal identifiers (emails, phone numbers, 12-digit IDs)
 * before sending user text to an external LLM API.
 */
class PiiSanitizer
{
    public static function scrub(string $text): string
    {
        // Mask email addresses
        $text = preg_replace('/[A-Z0-9._%+\-]+@[A-Z0-9.\-]+\.[A-Z]{2,}/i', '[REDACTED_EMAIL]', $text) ?? $text;

        // Mask 12-digit government IDs (e.g., Aadhaar-style spaced or continuous digits)
        $text = preg_replace('/\b\d{4}[\s\-]?\d{4}[\s\-]?\d{4}\b/', '[REDACTED_ID]', $text) ?? $text;

        // Mask phone numbers (+91 / 10-digit mobile numbers)
        $text = preg_replace('/(?:\+?\d{1,3}[\s\-]?)?(?:\(?\d{3,5}\)?[\s\-]?)?\d{5}[\s\-]?\d{5}\b/', '[REDACTED_PHONE]', $text) ?? $text;

        return $text;
    }
}

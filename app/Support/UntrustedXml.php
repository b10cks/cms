<?php

namespace App\Support;

use DOMDocument;

/**
 * Loads an uploaded XML file without letting it reach anything else.
 *
 * No network access, no DTD: a document type is where external entities and
 * entity expansion bombs live, and no format we import needs one.
 */
final class UntrustedXml
{
    public static function load(string $path): ?DOMDocument
    {
        $dom = new DOMDocument();
        $previous = libxml_use_internal_errors(true);

        try {
            $loaded = $dom->load($path, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previous);
        }

        if (! $loaded || $dom->doctype !== null || $dom->documentElement === null) {
            return null;
        }

        return $dom;
    }
}

<?php

namespace App\Services;

use DOMDocument;
use DOMNode;

class CrossfitMarkup
{
    private const TAGS = ['p', 'br', 'strong', 'em', 'u', 's', 'blockquote', 'h1', 'h2', 'h3', 'ol', 'ul', 'li', 'a'];

    public function clean(string $html): string
    {
        $source = new DOMDocument('1.0', 'UTF-8');
        $previous = libxml_use_internal_errors(true);
        try {
            $source->loadHTML('<?xml encoding="utf-8"?><body>'.$html.'</body>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
            $target = new DOMDocument('1.0', 'UTF-8');
            $body = $source->getElementsByTagName('body')->item(0);
            if ($body) {
                foreach ($body->childNodes as $child) {
                    $this->copy($child, $target, $target);
                }
            }
            return $target->saveHTML() ?: '';
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previous);
        }
    }

    private function copy(DOMNode $source, DOMDocument $document, DOMNode $parent): void
    {
        if ($source->nodeType === XML_TEXT_NODE) {
            $parent->appendChild($document->createTextNode($source->textContent));
            return;
        }
        if ($source->nodeType !== XML_ELEMENT_NODE) {
            return;
        }
        $tag = strtolower($source->nodeName);
        $safe = in_array($tag, self::TAGS, true) ? $document->createElement($tag) : null;
        if ($safe && $tag === 'a') {
            $href = trim($source->attributes?->getNamedItem('href')?->nodeValue ?? '');
            if (preg_match('~^https?://~i', $href)) {
                $safe->setAttribute('href', $href);
                $safe->setAttribute('rel', 'noopener noreferrer');
            }
        }
        if ($safe) {
            $parent->appendChild($safe);
            $parent = $safe;
        }
        foreach ($source->childNodes as $child) {
            $this->copy($child, $document, $parent);
        }
    }
}

<?php

namespace App\Actions;

use DOMDocument;
use Illuminate\Support\Str;

class BuildHandbookContentsAction
{
    /**
     * @return array{html: string, headings: list<array{id: string, text: string, level: int}>}
     */
    public function handle(string $html): array
    {
        $document = new DOMDocument;
        $previousErrors = libxml_use_internal_errors(true);
        $document->loadHTML('<?xml encoding="utf-8" ?><div>'.$html.'</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
        libxml_clear_errors();
        libxml_use_internal_errors($previousErrors);

        $headings = [];
        $usedIds = [];

        foreach ($document->getElementsByTagName('*') as $element) {
            if (! preg_match('/^h([1-6])$/', $element->tagName, $matches)) {
                continue;
            }

            $text = trim($element->textContent);

            if ($text === '') {
                continue;
            }

            $baseId = Str::slug($text) ?: 'section';
            $id = $baseId;
            $suffix = 2;

            while (isset($usedIds[$id])) {
                $id = $baseId.'-'.$suffix++;
            }

            $usedIds[$id] = true;
            $element->setAttribute('id', $id);
            $headings[] = ['id' => $id, 'text' => $text, 'level' => (int) $matches[1]];
        }

        return [
            'html' => (string) $document->saveHTML($document->documentElement),
            'headings' => $headings,
        ];
    }
}

<?php

namespace App\Services;

use DOMDocument;
use DOMElement;
use DOMXPath;
use ZipArchive;

/**
 * ModuleContentExtractorService
 *
 * Extracts formatted, XSS-safe HTML previews directly in PHP from uploaded module files
 * (DOCX, PPTX, XLSX, TXT/CSV, images) so students can read module contents inline
 * in the browser without downloading or requiring LibreOffice.
 */
class ModuleContentExtractorService
{
    private const W_NS = 'http://schemas.openxmlformats.org/wordprocessingml/2006/main';
    private const R_NS = 'http://schemas.openxmlformats.org/officeDocument/2006/relationships';
    private const A_NS = 'http://schemas.openxmlformats.org/drawingml/2006/main';

    /**
     * Extract preview payload for inline browser rendering.
     *
     * @return array{type: string, html: string, meta: array<string, mixed>}
     */
    public function extract(string $absolutePath, string $fileName): array
    {
        if (!file_exists($absolutePath)) {
            throw new \RuntimeException("File materi tidak ditemukan: {$fileName}");
        }

        $ext = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));

        return match ($ext) {
            'docx' => $this->extractDocx($absolutePath),
            'pptx' => $this->extractPptx($absolutePath),
            'xlsx' => $this->extractXlsx($absolutePath),
            'txt', 'csv', 'md' => $this->extractPlainText($absolutePath, $ext),
            'jpg', 'jpeg', 'png', 'gif', 'webp' => $this->extractImage($absolutePath, $ext, $fileName),
            default => $this->fallbackUnsupported($ext, $fileName),
        };
    }

    protected function extractDocx(string $absPath): array
    {
        if (!class_exists(ZipArchive::class)) {
            return $this->fallbackUnsupported('docx', basename($absPath), 'Ekstensi PHP ZipArchive tidak tersedia.');
        }

        $zip = new ZipArchive();
        if ($zip->open($absPath) !== true) {
            return $this->fallbackUnsupported('docx', basename($absPath), 'File DOCX tidak dapat dibuka.');
        }

        try {
            $documentXml = $zip->getFromName('word/document.xml');
            if (!$documentXml) {
                return $this->fallbackUnsupported('docx', basename($absPath), 'Konten document.xml tidak ditemukan di arsip DOCX.');
            }

            $imageMap = $this->loadDocxImages($zip);

            $dom = new DOMDocument();
            libxml_use_internal_errors(true);
            $dom->loadXML($documentXml);
            libxml_clear_errors();

            $xpath = new DOMXPath($dom);
            $xpath->registerNamespace('w', self::W_NS);
            $xpath->registerNamespace('a', self::A_NS);
            $xpath->registerNamespace('r', self::R_NS);

            $bodyNodes = $xpath->query('/w:document/w:body/*');
            $htmlParts = [];
            $inList = false;

            if ($bodyNodes) {
                foreach ($bodyNodes as $node) {
                    if (!$node instanceof DOMElement) {
                        continue;
                    }

                    if ($node->localName === 'p') {
                        $isList = $xpath->query('./w:pPr/w:numPr', $node)->length > 0;
                        $pHtml = $this->renderDocxParagraphInner($xpath, $node, $imageMap);

                        if ($pHtml === '') {
                            if ($inList) {
                                $htmlParts[] = '</ul>';
                                $inList = false;
                            }
                            continue;
                        }

                        if ($isList) {
                            if (!$inList) {
                                $htmlParts[] = '<ul class="doc-list">';
                                $inList = true;
                            }
                            $htmlParts[] = "<li>{$pHtml}</li>";
                            continue;
                        }

                        if ($inList) {
                            $htmlParts[] = '</ul>';
                            $inList = false;
                        }

                        $tag = $this->resolveDocxParagraphTag($xpath, $node);
                        $htmlParts[] = "<{$tag} class=\"doc-{$tag}\">{$pHtml}</{$tag}>";
                    } elseif ($node->localName === 'tbl') {
                        if ($inList) {
                            $htmlParts[] = '</ul>';
                            $inList = false;
                        }
                        $htmlParts[] = $this->renderDocxTable($xpath, $node, $imageMap);
                    }
                }
            }

            if ($inList) {
                $htmlParts[] = '</ul>';
            }

            $html = implode("\n", array_filter($htmlParts));
            if ($html === '') {
                $html = '<p class="doc-empty">Dokumen tidak memiliki konten teks yang dapat ditampilkan.</p>';
            }

            return [
                'type' => 'docx',
                'html' => $html,
                'meta' => ['images_count' => count($imageMap)],
            ];
        } finally {
            $zip->close();
        }
    }

    protected function loadDocxImages(ZipArchive $zip): array
    {
        $relsXml = $zip->getFromName('word/_rels/document.xml.rels');
        if (!$relsXml) {
            return [];
        }

        $dom = new DOMDocument();
        libxml_use_internal_errors(true);
        $dom->loadXML($relsXml);
        libxml_clear_errors();

        $map = [];
        foreach ($dom->getElementsByTagName('Relationship') as $rel) {
            if (!$rel instanceof DOMElement) {
                continue;
            }
            $id = $rel->getAttribute('Id');
            $target = $rel->getAttribute('Target');
            if (!$id || !$target || str_starts_with($target, 'http')) {
                continue;
            }
            $normalized = ltrim(str_replace('\\', '/', $target), '/');
            if (!str_starts_with($normalized, 'word/')) {
                $normalized = 'word/' . $normalized;
            }
            $ext = strtolower(pathinfo($normalized, PATHINFO_EXTENSION));
            $mime = match ($ext) {
                'png' => 'image/png',
                'jpg', 'jpeg' => 'image/jpeg',
                'gif' => 'image/gif',
                'webp' => 'image/webp',
                default => null,
            };
            if (!$mime) {
                continue;
            }
            $bytes = $zip->getFromName($normalized);
            if ($bytes !== false && strlen($bytes) <= 4 * 1024 * 1024) {
                $map[$id] = 'data:' . $mime . ';base64,' . base64_encode($bytes);
            }
        }

        return $map;
    }

    protected function resolveDocxParagraphTag(DOMXPath $xpath, DOMElement $pNode): string
    {
        $styleNodes = $xpath->query('./w:pPr/w:pStyle', $pNode);
        if (!$styleNodes || $styleNodes->length === 0) {
            return 'p';
        }
        $styleEl = $styleNodes->item(0);
        if (!$styleEl instanceof DOMElement) {
            return 'p';
        }
        $val = strtolower($styleEl->getAttributeNS(self::W_NS, 'val') ?: $styleEl->getAttribute('w:val'));

        return match (true) {
            $val === 'title' || str_contains($val, 'heading1') || $val === '1' => 'h1',
            $val === 'subtitle' || str_contains($val, 'heading2') || $val === '2' => 'h2',
            str_contains($val, 'heading3') || $val === '3' => 'h3',
            str_contains($val, 'heading4') || $val === '4' => 'h4',
            default => 'p',
        };
    }

    protected function renderDocxParagraphInner(DOMXPath $xpath, DOMElement $pNode, array $imageMap): string
    {
        $parts = [];

        // Process direct runs and runs inside hyperlinks cleanly without double-visiting
        foreach ($pNode->childNodes as $child) {
            if (!$child instanceof DOMElement) {
                continue;
            }
            if ($child->localName === 'r') {
                $parts[] = $this->renderDocxRun($xpath, $child, $imageMap);
            } elseif ($child->localName === 'hyperlink') {
                foreach ($child->childNodes as $sub) {
                    if ($sub instanceof DOMElement && $sub->localName === 'r') {
                        $parts[] = $this->renderDocxRun($xpath, $sub, $imageMap);
                    }
                }
            }
        }

        return trim(implode('', $parts));
    }

    protected function renderDocxRun(DOMXPath $xpath, DOMElement $run, array $imageMap): string
    {
        $out = '';

        // Inline images via drawing/blip
        $blips = $xpath->query('.//a:blip', $run);
        if ($blips) {
            foreach ($blips as $blip) {
                if (!$blip instanceof DOMElement) {
                    continue;
                }
                $rId = $blip->getAttributeNS(self::R_NS, 'embed') ?: $blip->getAttribute('r:embed');
                if ($rId && isset($imageMap[$rId])) {
                    $out .= '<div class="doc-image-wrap"><img src="' . $imageMap[$rId] . '" alt="Gambar Materi" class="doc-image"></div>';
                }
            }
        }

        $textBuf = '';
        foreach ($run->childNodes as $child) {
            if (!$child instanceof DOMElement) {
                continue;
            }
            if ($child->localName === 't') {
                $textBuf .= e($child->textContent);
            } elseif ($child->localName === 'br') {
                $textBuf .= '<br>';
            } elseif ($child->localName === 'tab') {
                $textBuf .= '&nbsp;&nbsp;&nbsp;&nbsp;';
            }
        }

        if ($textBuf !== '') {
            $isBold = $xpath->query('./w:rPr/w:b', $run)->length > 0;
            $isItalic = $xpath->query('./w:rPr/w:i', $run)->length > 0;
            $isUnderline = $xpath->query('./w:rPr/w:u', $run)->length > 0;

            if ($isBold) $textBuf = "<strong>{$textBuf}</strong>";
            if ($isItalic) $textBuf = "<em>{$textBuf}</em>";
            if ($isUnderline) $textBuf = "<u>{$textBuf}</u>";
            $out .= $textBuf;
        }

        return $out;
    }

    protected function renderDocxTable(DOMXPath $xpath, DOMElement $tblNode, array $imageMap): string
    {
        $rows = $xpath->query('./w:tr', $tblNode);
        if (!$rows || $rows->length === 0) {
            return '';
        }

        $html = '<div class="doc-table-wrap"><table class="doc-table"><tbody>';
        foreach ($rows as $rowIndex => $row) {
            if (!$row instanceof DOMElement) {
                continue;
            }
            $html .= '<tr>';
            $cells = $xpath->query('./w:tc', $row);
            if ($cells) {
                foreach ($cells as $cell) {
                    if (!$cell instanceof DOMElement) {
                        continue;
                    }
                    $cellParas = [];
                    foreach ($xpath->query('./w:p', $cell) ?: [] as $cp) {
                        if ($cp instanceof DOMElement) {
                            $inner = $this->renderDocxParagraphInner($xpath, $cp, $imageMap);
                            if ($inner !== '') {
                                $cellParas[] = $inner;
                            }
                        }
                    }
                    $tag = $rowIndex === 0 ? 'th' : 'td';
                    $content = implode('<br>', $cellParas);
                    $html .= "<{$tag}>{$content}</{$tag}>";
                }
            }
            $html .= '</tr>';
        }
        $html .= '</tbody></table></div>';

        return $html;
    }

    protected function extractPptx(string $absPath): array
    {
        if (!class_exists(ZipArchive::class)) {
            return $this->fallbackUnsupported('pptx', basename($absPath), 'Ekstensi PHP ZipArchive tidak tersedia.');
        }

        $zip = new ZipArchive();
        if ($zip->open($absPath) !== true) {
            return $this->fallbackUnsupported('pptx', basename($absPath), 'File PPTX tidak dapat dibuka.');
        }

        try {
            $slides = [];
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $name = $zip->getNameIndex($i);
                if (preg_match('/^ppt\/slides\/slide(\d+)\.xml$/i', $name, $m)) {
                    $slides[(int) $m[1]] = $name;
                }
            }
            ksort($slides);

            if (empty($slides)) {
                return $this->fallbackUnsupported('pptx', basename($absPath), 'Slide tidak ditemukan dalam file PPTX.');
            }

            $parts = [];
            foreach ($slides as $num => $entryName) {
                $xml = $zip->getFromName($entryName);
                if (!$xml) {
                    continue;
                }
                $dom = new DOMDocument();
                libxml_use_internal_errors(true);
                $dom->loadXML($xml);
                libxml_clear_errors();

                $xpath = new DOMXPath($dom);
                $xpath->registerNamespace('a', self::A_NS);

                $paragraphs = [];
                foreach ($xpath->query('//a:p') ?: [] as $p) {
                    if (!$p instanceof DOMElement) {
                        continue;
                    }
                    $line = '';
                    foreach ($xpath->query('.//a:t', $p) ?: [] as $t) {
                        $line .= $t->textContent;
                    }
                    $trimmed = trim($line);
                    if ($trimmed !== '') {
                        $paragraphs[] = '<p>' . e($trimmed) . '</p>';
                    }
                }

                $body = !empty($paragraphs)
                    ? implode("\n", $paragraphs)
                    : '<p class="doc-empty">(Slide berisi elemen visual / non-teks)</p>';

                $parts[] = "<div class=\"doc-slide\"><div class=\"doc-slide-header\">Slide {$num}</div><div class=\"doc-slide-body\">{$body}</div></div>";
            }

            return [
                'type' => 'pptx',
                'html' => implode("\n", $parts),
                'meta' => ['slides_count' => count($slides)],
            ];
        } finally {
            $zip->close();
        }
    }

    protected function extractXlsx(string $absPath): array
    {
        if (!class_exists(ZipArchive::class)) {
            return $this->fallbackUnsupported('xlsx', basename($absPath), 'Ekstensi PHP ZipArchive tidak tersedia.');
        }

        $zip = new ZipArchive();
        if ($zip->open($absPath) !== true) {
            return $this->fallbackUnsupported('xlsx', basename($absPath), 'File XLSX tidak dapat dibuka.');
        }

        try {
            $sharedStrings = [];
            $sharedXml = $zip->getFromName('xl/sharedStrings.xml');
            if ($sharedXml) {
                $sx = @simplexml_load_string($sharedXml);
                if ($sx && isset($sx->si)) {
                    foreach ($sx->si as $si) {
                        if (isset($si->t)) {
                            $sharedStrings[] = (string) $si->t;
                        } elseif (isset($si->r)) {
                            $buf = '';
                            foreach ($si->r as $r) {
                                $buf .= (string) ($r->t ?? '');
                            }
                            $sharedStrings[] = $buf;
                        } else {
                            $sharedStrings[] = '';
                        }
                    }
                }
            }

            $sheets = [];
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $name = $zip->getNameIndex($i);
                if (preg_match('/^xl\/worksheets\/sheet(\d+)\.xml$/i', $name, $m)) {
                    $sheets[(int) $m[1]] = $name;
                }
            }
            ksort($sheets);

            if (empty($sheets)) {
                return $this->fallbackUnsupported('xlsx', basename($absPath), 'Worksheet tidak ditemukan.');
            }

            $parts = [];
            foreach ($sheets as $num => $entryName) {
                $xml = $zip->getFromName($entryName);
                $sheetObj = $xml ? @simplexml_load_string($xml) : false;
                if (!$sheetObj || !isset($sheetObj->sheetData)) {
                    continue;
                }

                $rowsHtml = [];
                foreach ($sheetObj->sheetData->row as $rowIdx => $row) {
                    $cells = [];
                    foreach ($row->c as $c) {
                        $type = (string) ($c['t'] ?? '');
                        $val = (string) ($c->v ?? '');
                        if ($type === 's' && is_numeric($val) && isset($sharedStrings[(int) $val])) {
                            $val = $sharedStrings[(int) $val];
                        } elseif ($type === 'inlineStr' && isset($c->is->t)) {
                            $val = (string) $c->is->t;
                        }
                        $cells[] = $val;
                    }
                    $tag = $rowIdx === 0 ? 'th' : 'td';
                    $cellsHtml = implode('', array_map(fn($v) => "<{$tag}>" . e($v) . "</{$tag}>", $cells));
                    $rowsHtml[] = "<tr>{$cellsHtml}</tr>";
                }

                $tableBody = implode("\n", $rowsHtml);
                $parts[] = "<div class=\"doc-sheet\"><h3 class=\"doc-h3\">Sheet {$num}</h3><div class=\"doc-table-wrap\"><table class=\"doc-table\"><tbody>{$tableBody}</tbody></table></div></div>";
            }

            return [
                'type' => 'xlsx',
                'html' => implode("\n", $parts) ?: '<p class="doc-empty">Spreadsheet kosong.</p>',
                'meta' => ['sheets_count' => count($sheets)],
            ];
        } finally {
            $zip->close();
        }
    }

    protected function extractPlainText(string $absPath, string $ext): array
    {
        $content = file_get_contents($absPath);
        if ($content === false) {
            return $this->fallbackUnsupported($ext, basename($absPath));
        }

        if ($ext === 'csv') {
            $lines = preg_split('/\r\n|\r|\n/', trim($content)) ?: [];
            $rowsHtml = [];
            foreach ($lines as $idx => $line) {
                $cols = str_getcsv($line);
                $tag = $idx === 0 ? 'th' : 'td';
                $rowsHtml[] = '<tr>' . implode('', array_map(fn($c) => "<{$tag}>" . e((string) $c) . "</{$tag}>", $cols)) . '</tr>';
            }
            return [
                'type' => 'csv',
                'html' => '<div class="doc-table-wrap"><table class="doc-table"><tbody>' . implode('', $rowsHtml) . '</tbody></table></div>',
                'meta' => [],
            ];
        }

        return [
            'type' => $ext,
            'html' => '<pre class="doc-pre">' . e($content) . '</pre>',
            'meta' => [],
        ];
    }

    protected function extractImage(string $absPath, string $ext, string $fileName): array
    {
        $mime = $ext === 'jpg' ? 'image/jpeg' : "image/{$ext}";
        $bytes = file_get_contents($absPath);
        if ($bytes === false) {
            return $this->fallbackUnsupported($ext, $fileName);
        }

        $src = 'data:' . $mime . ';base64,' . base64_encode($bytes);
        $safeName = e($fileName);

        return [
            'type' => 'image',
            'html' => "<div class=\"doc-image-wrap\"><img src=\"{$src}\" alt=\"{$safeName}\" class=\"doc-image\"></div>",
            'meta' => [],
        ];
    }

    protected function fallbackUnsupported(string $ext, string $fileName, ?string $detail = null): array
    {
        $extUpper = e(strtoupper($ext ?: 'FILE'));
        $safeName = e($fileName);
        $note = $detail
            ? e($detail)
            : "Format biner lama ({$extUpper}) tidak mendukung pratinjau langsung di browser tanpa konversi.";

        return [
            'type' => 'unsupported',
            'html' => "<div class=\"doc-fallback\"><h3>{$safeName}</h3><p>{$note}</p></div>",
            'meta' => [],
        ];
    }
}

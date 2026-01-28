<?php

namespace App\Services;

use Smalot\PdfParser\Parser;
use ZipArchive;

class TextExtractionService
{
    public function extract(string $filePath, string $extension): string
    {
        $extension = strtolower($extension);

        if ($extension === 'pdf') {
            return $this->extractPdf($filePath);
        }

        if ($extension === 'docx') {
            return $this->extractDocx($filePath);
        }

        return '';
    }

    protected function extractPdf(string $filePath): string
    {
        try {
            $parser = new Parser();
            $pdf = $parser->parseFile($filePath);
            return $pdf->getText();
        } catch (\Exception $e) {
            return "Error parsing PDF: " . $e->getMessage();
        }
    }

    protected function extractDocx(string $filePath): string
    {
        $content = '';
        $zip = new ZipArchive;

        if ($zip->open($filePath) === true) {
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $entry = $zip->getNameIndex($i);
                if ($entry === 'word/document.xml') {
                    $xml = $zip->getFromIndex($i);
                    $dom = new \DOMDocument;
                    $dom->loadXML($xml);
                    $content = $dom->saveXML();
                    // Strip tags to get plain text
                    $content = strip_tags($content);
                    break;
                }
            }
            $zip->close();
        }

        return $content;
    }
}

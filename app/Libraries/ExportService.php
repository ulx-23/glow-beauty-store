<?php

namespace App\Libraries;

use CodeIgniter\HTTP\ResponseInterface;

class ExportService
{
    /**
     * Generates a clean, formatted Excel (.xls SpreadsheetML XML) file compatible with Microsoft Excel, LibreOffice & Google Sheets.
     */
    public static function downloadExcel(string $filename, string $sheetTitle, array $headers, array $rows): ResponseInterface
    {
        $safeTitle = htmlspecialchars(mb_substr($sheetTitle, 0, 30), ENT_XML1 | ENT_QUOTES, 'UTF-8');

        $xml  = '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
        $xml .= '<?mso-application progid="Excel.Sheet"?>' . "\n";
        $xml .= '<Workbook xmlns="urn:schemas-microsoft-com:office:spreadsheet" xmlns:ss="urn:schemas-microsoft-com:office:spreadsheet">' . "\n";
        $xml .= '<Styles>';
        $xml .= '<Style ss:ID="Header"><Font ss:Bold="1" ss:Color="#FFFFFF"/><Interior ss:Color="#8F385B" ss:Pattern="Solid"/></Style>';
        $xml .= '<Style ss:ID="Cell"><Font ss:Color="#29232A"/></Style>';
        $xml .= '</Styles>';
        $xml .= '<Worksheet ss:Name="' . $safeTitle . '"><Table>' . "\n";

        $xml .= '<Row>';
        foreach ($headers as $h) {
            $val  = htmlspecialchars((string) $h, ENT_XML1 | ENT_QUOTES, 'UTF-8');
            $xml .= '<Cell ss:StyleID="Header"><Data ss:Type="String">' . $val . '</Data></Cell>';
        }
        $xml .= '</Row>' . "\n";

        foreach ($rows as $row) {
            $xml .= '<Row>';
            foreach ($row as $cell) {
                if (is_int($cell) || is_float($cell) || (is_string($cell) && preg_match('/^-?\d+(\.\d+)?$/', $cell) && strlen($cell) < 15 && ! str_starts_with($cell, '0'))) {
                    $xml .= '<Cell ss:StyleID="Cell"><Data ss:Type="Number">' . $cell . '</Data></Cell>';
                } else {
                    $val  = htmlspecialchars((string) ($cell ?? ''), ENT_XML1 | ENT_QUOTES, 'UTF-8');
                    $xml .= '<Cell ss:StyleID="Cell"><Data ss:Type="String">' . $val . '</Data></Cell>';
                }
            }
            $xml .= '</Row>' . "\n";
        }

        $xml .= '</Table></Worksheet></Workbook>';

        $cleanFilename = preg_replace('/[^a-zA-Z0-9_\-\.]/', '-', $filename);
        if (! str_ends_with($cleanFilename, '.xls')) {
            $cleanFilename .= '.xls';
        }

        return service('response')
            ->setHeader('Content-Type', 'application/vnd.ms-excel; charset=UTF-8')
            ->setHeader('Content-Disposition', 'attachment; filename="' . $cleanFilename . '"')
            ->setHeader('Cache-Control', 'max-age=0')
            ->setBody($xml);
    }
}

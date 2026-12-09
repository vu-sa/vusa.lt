<?php

namespace App\Support\Spreadsheet;

use PhpOffice\PhpSpreadsheet\Cell\StringValueBinder;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SpreadsheetWriter
{
    /**
     * Stream a 2D array of rows as an .xlsx download.
     *
     * @param  array<int, array<int, mixed>>  $rows
     */
    public static function downloadXlsx(array $rows, string $filename): StreamedResponse
    {
        return self::downloadXlsxSheets(['Worksheet' => $rows], $filename);
    }

    /**
     * @param  array<string, array<int, array<int, mixed>>>  $sheets
     */
    public static function downloadXlsxSheets(array $sheets, string $filename): StreamedResponse
    {
        $spreadsheet = new Spreadsheet;
        $spreadsheet->setValueBinder((new StringValueBinder)->setNumericConversion(false)->setBooleanConversion(false));
        $firstSheet = $spreadsheet->getActiveSheet();
        foreach ($sheets as $title => $rows) {
            $sheet = $firstSheet ?? $spreadsheet->createSheet();
            $firstSheet = null;
            $sheet->setTitle($title)->fromArray($rows, null, 'A1', true);
        }

        $writer = new Xlsx($spreadsheet);

        $headers = [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => sprintf('attachment; filename="%s"', addcslashes($filename, '"\\')),
            'Cache-Control' => 'max-age=0, no-cache, no-store, must-revalidate',
            'Pragma' => 'public',
        ];

        return new StreamedResponse(function () use ($writer): void {
            $writer->save('php://output');
        }, 200, $headers);
    }
}

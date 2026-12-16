<?php

namespace App\Exports;

use App\Support\ItemImport;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/** The sample file for "Import from Excel": headings and a few example rows. */
class ItemImportSample implements FromArray, ShouldAutoSize, WithStyles
{
    public function array(): array
    {
        return ItemImport::sample();
    }

    public function styles(Worksheet $sheet): array
    {
        $sheet->freezePane('A2');
        $sheet->getStyle('E:F')->getNumberFormat()->setFormatCode('@');

        return [1 => ['font' => ['bold' => true], 'fill' => ['fillType' => 'solid', 'startColor' => ['rgb' => 'E3F2FD']]]];
    }
}

<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithColumnFormatting;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/**
 * Satu sheet generik untuk export analitik BBM/EV:
 * judul sheet, baris header, data, format kolom (tanggal/angka), freeze header, dan AutoFilter.
 */
class FuelLogAnalyticsSheet implements FromArray, WithHeadings, WithTitle, WithStyles, WithColumnFormatting, WithEvents, ShouldAutoSize
{
    protected string $title;
    protected array $headings;
    protected array $rows;
    protected array $formats;
    protected bool $autoFilter;

    /**
     * @param array $formats  [huruf kolom => format PhpSpreadsheet], mis. ['F' => NumberFormat::FORMAT_DATE_DDMMYYYY]
     */
    public function __construct(string $title, array $headings, array $rows, array $formats = [], bool $autoFilter = true)
    {
        $this->title = $title;
        $this->headings = $headings;
        $this->rows = $rows;
        $this->formats = $formats;
        $this->autoFilter = $autoFilter;
    }

    public function array(): array
    {
        return $this->rows;
    }

    public function headings(): array
    {
        return $this->headings;
    }

    public function title(): string
    {
        return $this->title;
    }

    public function columnFormats(): array
    {
        return $this->formats;
    }

    public function styles(Worksheet $sheet)
    {
        $lastCol = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex(max(1, count($this->headings)));

        $sheet->getStyle("A1:{$lastCol}1")->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => 'solid', 'startColor' => ['rgb' => '1F4E78']],
            'alignment' => ['vertical' => 'center', 'wrapText' => true],
        ]);
        $sheet->freezePane('A2');

        return [];
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                if (!$this->autoFilter || empty($this->rows)) {
                    return;
                }
                $lastCol = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex(max(1, count($this->headings)));
                $lastRow = count($this->rows) + 1;
                $event->sheet->getDelegate()->setAutoFilter("A1:{$lastCol}{$lastRow}");
            },
        ];
    }
}

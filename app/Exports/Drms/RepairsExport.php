<?php

namespace App\Exports\Drms;

use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\WithColumnFormatting;
use Maatwebsite\Excel\Concerns\WithColumnWidths;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Shared\Date as XlDate;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/**
 * Export Perbaikan / Kerusakan (/drms/repairs) -- isi SAMA dengan hasil filter di halaman.
 */
class RepairsExport implements FromQuery, WithHeadings, WithMapping, WithColumnFormatting, WithColumnWidths, WithStyles
{
    protected $query;
    protected int $no = 0;

    public const STATUS_LABELS = [
        'open'     => 'Open',
        'progress' => 'Progress',
        'done'     => 'Done',
        'rejected' => 'Rejected',
    ];

    public function __construct($query)
    {
        $this->query = $query;
    }

    public function query()
    {
        return $this->query;
    }

    public function headings(): array
    {
        return [
            'No', 'Tanggal Lapor', 'Plat Nomor', 'Tipe Kendaraan', 'Keluhan', 'Diagnosa',
            'Sparepart Diganti', 'Biaya Jasa (Rp)', 'Biaya Sparepart (Rp)', 'Total Biaya (Rp)',
            'Status', 'Tanggal Selesai', 'Pelapor', 'Disetujui Oleh', 'Alasan Ditolak', 'Catatan',
        ];
    }

    public function map($r): array
    {
        $labor = (float) $r->labor_cost;
        $parts = (float) $r->parts_cost;

        return [
            ++$this->no,
            $r->report_date ? XlDate::PHPToExcel($r->report_date) : null,
            $r->vehicle->plate_number ?? '-',
            $r->vehicle->type ?? '-',
            $r->complaint,
            $r->diagnosis,
            $r->parts_replaced,
            $labor,
            $parts,
            (float) ($r->total_cost ?? ($labor + $parts)),
            self::STATUS_LABELS[$r->status] ?? $r->status,
            $r->completed_at ? XlDate::PHPToExcel($r->completed_at) : null,
            $r->reporter->name ?? '-',
            $r->approver->name ?? '-',
            $r->rejection_reason,
            $r->notes,
        ];
    }

    public function columnFormats(): array
    {
        return [
            'B' => NumberFormat::FORMAT_DATE_DDMMYYYY,
            'H' => '#,##0',
            'I' => '#,##0',
            'J' => '#,##0',
            'L' => NumberFormat::FORMAT_DATE_DDMMYYYY,
        ];
    }

    public function columnWidths(): array
    {
        return [
            'A' => 6,  'B' => 14, 'C' => 14, 'D' => 20, 'E' => 40, 'F' => 34,
            'G' => 30, 'H' => 16, 'I' => 18, 'J' => 16, 'K' => 12, 'L' => 16,
            'M' => 22, 'N' => 22, 'O' => 30, 'P' => 36,
        ];
    }

    public function styles(Worksheet $sheet)
    {
        $last = $sheet->getHighestColumn();
        $rows = $sheet->getHighestRow();
        $range = "A1:{$last}{$rows}";

        $sheet->getStyle("A1:{$last}1")->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '2563EB']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER, 'wrapText' => true],
        ]);
        $sheet->getRowDimension(1)->setRowHeight(30);
        $sheet->getStyle($range)->getAlignment()->setVertical(Alignment::VERTICAL_TOP);
        $sheet->getStyle("E2:G{$rows}")->getAlignment()->setWrapText(true);
        $sheet->getStyle("O2:P{$rows}")->getAlignment()->setWrapText(true);
        $sheet->getStyle($range)->getBorders()->getAllBorders()->setBorderStyle('thin')->getColor()->setRGB('D1D5DB');
        $sheet->freezePane('A2');
        $sheet->setAutoFilter("A1:{$last}1");

        return [];
    }
}

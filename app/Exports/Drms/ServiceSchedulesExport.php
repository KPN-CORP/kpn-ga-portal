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
 * Export Servis Rutin (/drms/service-schedules) -- isi SAMA dengan hasil filter di halaman.
 */
class ServiceSchedulesExport implements FromQuery, WithHeadings, WithMapping, WithColumnFormatting, WithColumnWidths, WithStyles
{
    protected $query;
    protected int $no = 0;

    public const TYPE_LABELS = [
        'oil_change'    => 'Ganti Oli',
        'filter_change' => 'Ganti Filter',
        'tune_up'       => 'Tune Up',
        'spooring'      => 'Spooring',
        'balancing'     => 'Balancing',
        'general'       => 'General',
    ];

    public const STATUS_LABELS = [
        'open'     => 'Menunggu Approval',
        'progress' => 'Dalam Proses',
        'done'     => 'Selesai',
        'rejected' => 'Ditolak',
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
            'No', 'Tanggal Servis', 'Plat Nomor', 'Tipe Kendaraan', 'Jenis Servis',
            'Odometer (km)', 'Bengkel', 'Biaya (Rp)',
            'Servis Berikutnya (Tanggal)', 'Servis Berikutnya (km)',
            'Status', 'Diajukan Oleh', 'Disetujui Oleh', 'Alasan Ditolak', 'Catatan',
        ];
    }

    public function map($s): array
    {
        $types = collect($s->service_type ?? [])
            ->map(fn ($t) => self::TYPE_LABELS[$t] ?? ucfirst(str_replace('_', ' ', $t)))
            ->implode(', ');

        return [
            ++$this->no,
            $s->service_date ? XlDate::PHPToExcel($s->service_date) : null,
            $s->vehicle->plate_number ?? '-',
            $s->vehicle->type ?? '-',
            $types,
            $s->odometer_at_service,
            $s->workshop_name,
            (float) $s->cost,
            $s->next_service_date ? XlDate::PHPToExcel($s->next_service_date) : null,
            $s->next_service_odometer,
            self::STATUS_LABELS[$s->status] ?? $s->status,
            $s->creator->name ?? '-',
            $s->approver->name ?? '-',
            $s->rejection_reason,
            $s->notes,
        ];
    }

    public function columnFormats(): array
    {
        return [
            'B' => NumberFormat::FORMAT_DATE_DDMMYYYY,
            'F' => '#,##0',
            'H' => '#,##0',
            'I' => NumberFormat::FORMAT_DATE_DDMMYYYY,
            'J' => '#,##0',
        ];
    }

    public function columnWidths(): array
    {
        return [
            'A' => 6,  'B' => 14, 'C' => 14, 'D' => 20, 'E' => 28,
            'F' => 14, 'G' => 24, 'H' => 16, 'I' => 18, 'J' => 18,
            'K' => 20, 'L' => 22, 'M' => 22, 'N' => 30, 'O' => 36,
        ];
    }

    public function styles(Worksheet $sheet)
    {
        $last = $sheet->getHighestColumn();
        $range = "A1:{$last}" . $sheet->getHighestRow();

        $sheet->getStyle("A1:{$last}1")->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '2563EB']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER, 'wrapText' => true],
        ]);
        $sheet->getRowDimension(1)->setRowHeight(30);
        $sheet->getStyle($range)->getAlignment()->setVertical(Alignment::VERTICAL_TOP);
        $sheet->getStyle("E2:E{$sheet->getHighestRow()}")->getAlignment()->setWrapText(true);
        $sheet->getStyle("N2:O{$sheet->getHighestRow()}")->getAlignment()->setWrapText(true);
        $sheet->getStyle($range)->getBorders()->getAllBorders()->setBorderStyle('thin')->getColor()->setRGB('D1D5DB');
        $sheet->freezePane('A2');
        $sheet->setAutoFilter("A1:{$last}1");

        return [];
    }
}

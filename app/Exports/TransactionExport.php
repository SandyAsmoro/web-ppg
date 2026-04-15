<?php

namespace App\Exports;

use App\Models\Transaction;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Font;

class TransactionExport implements FromCollection, WithHeadings, WithMapping, ShouldAutoSize, WithStyles, WithTitle
{
    protected $type;
    protected $dateFrom;
    protected $dateTo;

    public function __construct($type = null, $dateFrom = null, $dateTo = null)
    {
        $this->type = $type;
        $this->dateFrom = $dateFrom;
        $this->dateTo = $dateTo;
    }

    public function collection()
    {
        $query = Transaction::query();

        if ($this->type) {
            $query->where('type', $this->type);
        }

        if ($this->dateFrom) {
            $query->whereDate('date', '>=', $this->dateFrom);
        }

        if ($this->dateTo) {
            $query->whereDate('date', '<=', $this->dateTo);
        }

        return $query->latest('date')->with('user')->get();
    }

    public function map($transaction): array
    {
        // Ensure date is converted to Carbon instance
        $date = is_string($transaction->date) ? \Carbon\Carbon::parse($transaction->date) : $transaction->date;
        $createdAt = is_string($transaction->created_at) ? \Carbon\Carbon::parse($transaction->created_at) : $transaction->created_at;

        return [
            $date->format('d-m-Y'),
            $transaction->description,
            $transaction->category,
            $transaction->type,
            'Rp ' . number_format($transaction->amount, 0, ',', '.'),
            $transaction->user->name ?? '-',
            $createdAt->format('d-m-Y H:i'),
        ];
    }

    public function headings(): array
    {
        return [
            'Tanggal',
            'Deskripsi',
            'Kategori',
            'Tipe Dana',
            'Nominal',
            'Dibuat Oleh',
            'Tanggal Dibuat',
        ];
    }

    public function styles(Worksheet $sheet)
    {
        return [
            1 => [
                'font' => [
                    'bold' => true,
                    'color' => ['rgb' => 'FFFFFF'],
                ],
                'fill' => [
                    'fillType' => Fill::FILL_SOLID,
                    'startColor' => ['rgb' => '1F2937'],
                ],
            ],
        ];
    }

    public function title(): string
    {
        return 'Transaksi Dana';
    }
}

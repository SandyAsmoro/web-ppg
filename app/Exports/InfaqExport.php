<?php

namespace App\Exports;

use App\Models\MuslimunForm;
use App\Models\MuslimunResponse;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Font;

class InfaqExport implements FromCollection, WithHeadings, WithMapping, ShouldAutoSize, WithStyles, WithTitle
{
    protected $formId;
    protected $infaqQuestionId;

    public function __construct($formId)
    {
        $this->formId = $formId;

        // Cari question ID untuk infaq
        $form = MuslimunForm::find($formId);
        if ($form) {
            $infaqQuestion = $form->questions()
                ->where('question_text', 'like', '%Infaq%')
                ->first();
            $this->infaqQuestionId = $infaqQuestion ? $infaqQuestion->id : null;
        }
    }

    public function collection()
    {
        return MuslimunResponse::where('muslimun_form_id', $this->formId)
            ->with(['user', 'answers'])
            ->whereHas('answers', function ($q) {
                $q->where('muslimun_question_id', $this->infaqQuestionId);
            })
            ->get();
    }

    public function map($response): array
    {
        $infaqAmount = 0;

        // Cari nilai infaq dari answers
        foreach ($response->answers as $answer) {
            if ($answer->muslimun_question_id == $this->infaqQuestionId) {
                $infaqAmount = (int) $answer->answer_value;
                break;
            }
        }

        return [
            $response->user->name ?? '-',
            $response->user->email ?? '-',
            'Rp ' . number_format($infaqAmount, 0, ',', '.'),
            $response->created_at->format('d-m-Y H:i'),
            $response->updated_at->format('d-m-Y H:i'),
        ];
    }

    public function headings(): array
    {
        return [
            'Nama Anggota',
            'Email',
            'Nominal Infaq',
            'Tanggal Input',
            'Tanggal Update',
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
                    'startColor' => ['rgb' => '059669'],
                ],
            ],
        ];
    }

    public function title(): string
    {
        $form = MuslimunForm::find($this->formId);
        return $form ? substr($form->title, 0, 31) : 'Infaq';
    }
}

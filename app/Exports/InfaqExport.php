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

        // Jika formId null, ambil semua question ID dari semua form yang punya pertanyaan infaq
        if ($formId === null) {
            $forms = MuslimunForm::with('questions')
                ->where('status', 'published')
                ->whereHas('questions', function ($q) {
                    $q->where('question_text', 'like', '%Infaq%');
                })
                ->get();

            $infaqQuestionIds = [];
            foreach ($forms as $form) {
                $infaqQuestion = $form->questions->where('question_text', 'like', '%Infaq%')->first();
                if ($infaqQuestion) {
                    $infaqQuestionIds[] = $infaqQuestion->id;
                }
            }
            $this->infaqQuestionId = $infaqQuestionIds; // Store as array
        } else {
            // Cari question ID untuk infaq dari form yang dipilih
            $form = MuslimunForm::with('questions')->find($formId);
            if ($form) {
                $infaqQuestion = $form->questions->where('question_text', 'like', '%Infaq%')->first();
                $this->infaqQuestionId = $infaqQuestion ? $infaqQuestion->id : null;
            }
        }
    }

    public function collection()
    {
        if ($this->formId === null) {
            // Jika export semua form
            return MuslimunResponse::with(['user', 'form', 'answers'])
                ->whereHas('answers', function ($q) {
                    $q->whereIn('muslimun_question_id', is_array($this->infaqQuestionId) ? $this->infaqQuestionId : [$this->infaqQuestionId]);
                })
                ->orderByDesc('updated_at')
                ->get();
        } else {
            // Jika export form spesifik
            return MuslimunResponse::where('muslimun_form_id', $this->formId)
                ->with(['user', 'answers'])
                ->whereHas('answers', function ($q) {
                    $q->where('muslimun_question_id', $this->infaqQuestionId);
                })
                ->get();
        }
    }

    public function map($response): array
    {
        $infaqAmount = 0;

        // Cari nilai infaq dari answers
        foreach ($response->answers as $answer) {
            $questionId = is_array($this->infaqQuestionId) ? $answer->muslimun_question_id : $this->infaqQuestionId;

            if (is_array($this->infaqQuestionId)) {
                // Jika array (export all), cek apakah answer ada di dalam array
                if (in_array($answer->muslimun_question_id, $this->infaqQuestionId)) {
                    $infaqAmount = (int) $answer->answer_value;
                    break;
                }
            } else {
                // Jika single ID (export specific form)
                if ($answer->muslimun_question_id == $this->infaqQuestionId) {
                    $infaqAmount = (int) $answer->answer_value;
                    break;
                }
            }
        }

        $row = [];

        // Jika export semua form, tambahkan nama form di kolom pertama
        if ($this->formId === null) {
            $row[] = $response->form->title ?? '-';
        }

        $row[] = $response->user->name ?? '-';
        $row[] = $response->user->email ?? '-';
        $row[] = 'Rp ' . number_format($infaqAmount, 0, ',', '.');
        $row[] = $response->created_at->format('d-m-Y H:i');
        $row[] = $response->updated_at->format('d-m-Y H:i');

        return $row;
    }

    public function headings(): array
    {
        $headings = [];

        // Jika export semua form, tambahkan kolom "Form" di awal
        if ($this->formId === null) {
            $headings[] = 'Nama Form';
        }

        $headings = array_merge($headings, [
            'Nama Anggota',
            'Email',
            'Nominal Infaq',
            'Tanggal Input',
            'Tanggal Update',
        ]);

        return $headings;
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
        if ($this->formId === null) {
            return 'Semua Form';
        }

        $form = MuslimunForm::find($this->formId);
        return $form ? substr($form->title, 0, 31) : 'Infaq';
    }
}

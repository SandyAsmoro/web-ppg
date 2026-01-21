<?php

namespace App\Exports;

use App\Models\MuslimunForm;
use App\Models\MuslimunResponse;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class MuslimunFormExport implements FromCollection, WithHeadings, WithMapping, ShouldAutoSize, WithStyles
{
    protected $formId;
    protected $form;
    protected $questions;

    public function __construct($formId)
    {
        $this->formId = $formId;
        // Ambil Form beserta Pertanyaannya (diurutkan)
        $this->form = MuslimunForm::with(['questions' => function($q) {
            $q->orderBy('order');
        }])->findOrFail($formId);

        $this->questions = $this->form->questions;
    }

    /**
    * Mengambil data response
    */
    public function collection()
    {
        return MuslimunResponse::with(['user', 'answers'])
            ->where('muslimun_form_id', $this->formId)
            ->latest()
            ->get();
    }

    /**
    * Membuat Judul Kolom (Header) Excel
    */
    public function headings(): array
    {
        // Kolom Statis
        $headers = [
            'No',
            'Tanggal Pengisian',
            'Nama User',
            'Email User',
        ];

        // Kolom Dinamis (Berdasarkan Pertanyaan Form)
        foreach ($this->questions as $question) {
            $headers[] = $question->question_text;
        }

        return $headers;
    }

    /**
    * Mapping Data per Baris
    */
    public function map($response): array
    {
        static $rowNumber = 0;
        $rowNumber++;

        // 1. Data Dasar
        $row = [
            $rowNumber,
            $response->created_at->format('d-m-Y H:i'),
            $response->user->name ?? 'User Terhapus',
            $response->user->email ?? '-',
        ];

        // 2. Data Jawaban Dinamis
        // Loop setiap pertanyaan di form, cari jawabannya di response ini
        foreach ($this->questions as $question) {
            // Cari jawaban yang question_id nya cocok
            $answer = $response->answers->where('muslimun_question_id', $question->id)->first();

            // Masukkan nilai jawaban atau '-' jika kosong
            $row[] = $answer ? $answer->answer_value : '-';
        }

        return $row;
    }

    public function styles(Worksheet $sheet)
    {
        return [
            // Bold pada baris pertama (Header)
            1 => ['font' => ['bold' => true]],
        ];
    }
}

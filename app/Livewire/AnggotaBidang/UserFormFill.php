<?php

namespace App\Livewire\AnggotaBidang;

use App\Models\MuslimunForm;
use App\Models\MuslimunResponse;
use App\Models\MuslimunAnswer;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Illuminate\Support\Facades\DB;

#[Layout('components.layouts.app')]
#[Title('Isi Form')]
class UserFormFill extends Component
{
    public MuslimunForm $form;
    public $existingResponseId = null; // Menyimpan ID jika sedang mode edit

    // Array untuk menampung jawaban: ['question_id' => 'jawaban']
    public $answers = [];

    public function mount($id)
    {
        // 1. Cek Role: Hanya Admin Bidang atau Super Admin yang boleh masuk
            $user = \Illuminate\Support\Facades\Auth::user();
            if (!$user || !$user->hasAnyRole(['admin-bidang', 'super-admin'])) {
                abort(403, 'Hanya Admin Bidang atau Super Admin yang dapat mengisi form ini.');
            }

        $this->form = MuslimunForm::with(['questions' => function($q) {
            $q->orderBy('order');
        }])->findOrFail($id);

        // 1. Cek Authorization
            $userId = \Illuminate\Support\Facades\Auth::id();
        $isAssigned = $this->form->assignedUsers()->where('user_id', $userId)->exists();

        if (!$isAssigned) {
            abort(403, 'Anda tidak memiliki akses ke form ini.');
        }

        // 2. Cek apakah user sudah pernah mengisi?
        $response = MuslimunResponse::with('answers')
            ->where('muslimun_form_id', $id)
            ->where('user_id', $userId)
            ->first();

        if ($response) {
            // MODE EDIT: Load jawaban lama
            $this->existingResponseId = $response->id;

            foreach ($response->answers as $answer) {
                $qId = $answer->muslimun_question_id;
                $qType = $this->form->questions->where('id', $qId)->first()->question_type ?? 'text';

                if ($qType === 'checkbox') {
                    // Jika checkbox, convert string "A, B, C" kembali ke array
                    $this->answers[$qId] = array_map('trim', explode(',', $answer->answer_value));
                } else {
                    $this->answers[$qId] = $answer->answer_value;
                }
            }
        } else {
            // MODE BARU: Initialize Answers Array kosong
            foreach ($this->form->questions as $question) {
                if ($question->question_type === 'checkbox') {
                    $this->answers[$question->id] = [];
                } else {
                    $this->answers[$question->id] = '';
                }
            }
        }
    }

    public function submit()
    {
        // Validasi
        $rules = [];
        $messages = [];

        foreach ($this->form->questions as $question) {
            $rules["answers.{$question->id}"] = 'required';
            $messages["answers.{$question->id}.required"] = "Pertanyaan '{$question->question_text}' wajib diisi.";
        }

        $this->validate($rules, $messages);

        DB::transaction(function () {
            // 1. Handle Header Response (Create atau Update Timestamp)
            $response = MuslimunResponse::updateOrCreate(
                [
                    'muslimun_form_id' => $this->form->id,
                        'user_id' => \Illuminate\Support\Facades\Auth::id(),
                ],
                [
                    'updated_at' => now() // Update timestamp agar tahu kapan terakhir diedit
                ]
            );

            // 2. Simpan Detail Jawaban
            // Strategi: Hapus jawaban lama untuk respon ini, lalu buat baru (cleanest way for updates)
            if ($this->existingResponseId) {
                MuslimunAnswer::where('muslimun_response_id', $response->id)->delete();
            }

            foreach ($this->answers as $questionId => $answerValue) {
                $finalValue = $answerValue;

                if (is_array($answerValue)) {
                    $finalValue = implode(', ', array_filter($answerValue));
                }

                MuslimunAnswer::create([
                    'muslimun_response_id' => $response->id,
                    'muslimun_question_id' => $questionId,
                    'answer_value' => $finalValue,
                ]);
            }
        });

        session()->flash('notify', [
            'type' => 'success',
            'title' => 'Berhasil Disimpan',
            'message' => $this->existingResponseId ? 'Jawaban Anda berhasil diperbarui.' : 'Jawaban Anda telah berhasil dikirim.'
        ]);

        return redirect()->route('muslimun-user.index');
    }

    public function render()
    {
        return view('livewire.anggota-bidang.user-form-fill');
    }
}

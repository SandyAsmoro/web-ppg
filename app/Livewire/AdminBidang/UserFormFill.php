<?php

namespace App\Livewire\AdminBidang;

use App\Models\Location;
use App\Models\MuslimunAnswer;
use App\Models\MuslimunForm;
use App\Models\MuslimunResponse;
use App\Models\Transaction;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('components.layouts.app')]
#[Title('Isi Form')]
class UserFormFill extends Component
{
    public MuslimunForm $form;

    public $existingResponseId = null;

    // Semua jawaban kini bersatu di array $answers, tidak perlu lagi properti terpisah
    public $answers = [];

    public function mount($id)
    {
        $user = \Illuminate\Support\Facades\Auth::user();
        if (! $user || ! $user->hasRole('admin-bidang')) {
            abort(403, 'Hanya Admin Bidang yang dapat mengisi form ini.');
        }

        $this->form = MuslimunForm::with(['questions' => function ($q) {
            $q->orderBy('order');
        }])->findOrFail($id);

        $userId = \Illuminate\Support\Facades\Auth::id();
        $isAssigned = $this->form->assignedUsers()->where('user_id', $userId)->exists();

        if (! $isAssigned) {
            abort(403, 'Anda tidak memiliki akses ke form ini.');
        }

        $response = MuslimunResponse::with('answers')
            ->where('muslimun_form_id', $id)
            ->where('user_id', $userId)
            ->first();

        if ($response) {
            $this->existingResponseId = $response->id;

            foreach ($response->answers as $answer) {
                $qId = $answer->muslimun_question_id;
                $qType = $this->form->questions->where('id', $qId)->first()->question_type ?? 'text';

                if ($qType === 'checkbox') {
                    $this->answers[$qId] = array_map('trim', explode(',', $answer->answer_value));
                } else {
                    $this->answers[$qId] = $answer->answer_value;
                }
            }
        } else {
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
        $rules = [];
        $messages = [];

        // Validasi Dinamis: Deteksi khusus untuk pertanyaan Infaq agar boleh diisi 0
        foreach ($this->form->questions as $question) {
            if (str_contains($question->question_text, 'Infaq')) {
                $rules["answers.{$question->id}"] = 'required|numeric|min:0';
                $messages["answers.{$question->id}.required"] = "Nominal infaq wajib diisi (isi 0 jika tidak ada).";
                $messages["answers.{$question->id}.numeric"] = "Nominal infaq harus berupa angka.";
                $messages["answers.{$question->id}.min"] = "Nominal infaq tidak boleh kurang dari 0.";
            } else {
                $rules["answers.{$question->id}"] = 'required';
                $messages["answers.{$question->id}.required"] = "Pertanyaan '{$question->question_text}' wajib diisi.";
            }
        }

        $this->validate($rules, $messages);

        DB::transaction(function () {
            
            $response = MuslimunResponse::updateOrCreate(
                [
                    'muslimun_form_id' => $this->form->id,
                    'user_id' => \Illuminate\Support\Facades\Auth::id(),
                ],
                [
                    'updated_at' => now()
                ]
            );

            if ($this->existingResponseId) {
                MuslimunAnswer::where('muslimun_response_id', $response->id)->delete();
            }

            $locationId = null;
            $infaqAmount = 0;

            foreach ($this->answers as $questionId => $answerValue) {
                $finalValue = $answerValue;
                
                if (is_array($answerValue)) {
                    $finalValue = implode(', ', array_filter($answerValue));
                }
                
                // Simpan jawaban ke tabel jawaban form utama
                MuslimunAnswer::create([
                    'muslimun_response_id' => $response->id,
                    'muslimun_question_id' => $questionId,
                    'answer_value' => $finalValue,
                ]);

                // Identifikasi Kelompok & Nominal Infaq
                $question = $this->form->questions->find($questionId);
                if ($question) {
                    if ($question->question_text === 'Kelompok yang diterobos' && $finalValue) {
                        $location = Location::where('name', $finalValue)->first();
                        $locationId = $location ? $location->id : null;
                    }
                    if (str_contains($question->question_text, 'Infaq') && $finalValue !== null) {
                        $infaqAmount = (float) $finalValue;
                    }
                }
            }

            // ========================================================
            // LOGIKA PENCEGAHAN DUPLIKAT DANA YANG SUPER KETAT
            // ========================================================
            $baseDescription = 'Infaq otomatis dari laporan form: ' . $this->form->title;

            // 1. Cari apakah sebelumnya user ini sudah pernah input infaq untuk form ini
            $existingTransaction = Transaction::where('user_id', \Illuminate\Support\Facades\Auth::id())
                ->where('category', 'Infaq Kelompok')
                ->where('description', 'like', $baseDescription . '%') // Pakai 'like' agar format lama tetap terdeteksi
                ->first();

            if ($infaqAmount > 0) {
                if ($existingTransaction) {
                    // 2. Jika SUDAH ADA, cukup UPDATE nominal dan lokasinya (Mencegah Duplikat)
                    $existingTransaction->update([
                        'amount' => $infaqAmount,
                        'location_id' => $locationId,
                        'date' => Carbon::now()->toDateString(), // Perbarui tanggal ke hari saat diedit
                    ]);
                } else {
                    // 3. Jika BELUM ADA, CREATE baru
                    Transaction::create([
                        'type' => 'Pemasukan',
                        'category' => 'Infaq Kelompok',
                        'amount' => $infaqAmount,
                        'description' => $baseDescription,
                        'date' => Carbon::now()->toDateString(),
                        'location_id' => $locationId,
                        'user_id' => \Illuminate\Support\Facades\Auth::id(),
                    ]);
                }
            } else {
                // 4. Jika saat diedit infaq diubah menjadi 0, maka HAPUS transaksi yang lama
                if ($existingTransaction) {
                    $existingTransaction->delete();
                }
            }
        });

        // ========================================================
        // MENGIRIM SINYAL REAL-TIME (WEBSOCKET) UNTUK FUND MANAGEMENT
        // ========================================================
        broadcast(new \App\Events\FundUpdated());

        session()->flash('notify', [
            'type' => 'success',
            'title' => 'Berhasil Disimpan',
            'message' => $this->existingResponseId 
                ? 'Jawaban Anda berhasil diperbarui.' 
                : 'Jawaban dan Data Infaq telah berhasil dikirim.'
        ]);

        return redirect()->route('muslimun-user.index');
    }

    public function render()
    {
        return view('livewire.admin-bidang.muslimun.user-form-fill');
    }
}

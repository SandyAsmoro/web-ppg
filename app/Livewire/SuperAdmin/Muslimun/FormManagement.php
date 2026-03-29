<?php

namespace App\Livewire\SuperAdmin\Muslimun;

use App\Exports\MuslimunFormExport;
use App\Models\Location;
use App\Models\MuslimunForm;
use App\Models\MuslimunQuestion;
use App\Models\User;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;
use Maatwebsite\Excel\Facades\Excel;

#[Layout('components.layouts.app')]
#[Title('Manajemen Form Muslimun')]
class FormManagement extends Component
{
    use WithPagination;

    public $modalOpen = false;

    public $isEdit = false;

    public $formId;

    public $title;

    public $description;

    public $questions = [];

    // Assignment Properties
    public $assignModalOpen = false;

    public $assignFormId;

    public $assignFormTitle;

    public $availableUsers = [];

    public $selectedUserIds = [];

    public $deleteModalOpen = false;

    public $deleteId = null;

    // DAFTAR KELOMPOK (FIXED)
    // private $fixedGroups = [
    //     'Brojoguno', 'Bandar Anyar', 'Bandar Lor', 'Wakhid Hasyim', 'Ploso', 'Maesan',
    //     'Muning', 'Pulosari', 'Campurejo Barat', 'Campurejo Timur', 'Bujel', 'Mrican',
    //     'Templek', 'Banyakan', 'Bagol 1', 'Bagol 2', 'Combre', 'Pojok Timur',
    //     'Pojok Barat', 'Pojok Utara', 'Pojok Raya', 'Bedrek', 'Pilangbango',
    //     'Sarasehan', 'Gambyok', 'Sagi',
    // ];

    // Mengambil daftar nama kelompok dari database (Kecuali Pondok Pesantren)
    private function getLocationOptions()
    {
        return Location::where('name', '!=', 'Pondok Pesantren')
            ->where('village', '!=', 'Pondok Pesantren') // Tambahkan ini jika Pondok Pesantren juga dicatat sebagai Desa
            ->orderBy('village')
            ->orderBy('name')
            ->pluck('name')
            ->implode(', ');
    }

    public function mount()
    {
        $this->resetFormState();
    }

    // Helper untuk mereset form ke kondisi awal dengan 2 pertanyaan wajib
    private function resetFormState()
    {
        $this->questions = [
            [
                'id' => null,
                'text' => 'Kelompok yang diterobos',
                'type' => 'select',
                'options' => $this->getLocationOptions(), // <-- UBAH BAGIAN INI
                'is_fixed' => true,
            ],
            // [MODIFIKASI] Pertanyaan Infaq Wajib
            [
                'id' => null,
                'text' => 'Nominal Infaq (Rp)',
                'type' => 'number', // Tipe Number agar outputnya angka
                'options' => '',
                'is_fixed' => true,
            ],
        ];
    }

    public function cancel()
    {
        $this->modalOpen = false;
        $this->assignModalOpen = false;

        $this->reset([
            'title', 'description', 'formId', 'isEdit',
            'assignFormId', 'assignFormTitle', 'availableUsers', 'selectedUserIds',
        ]);

        $this->resetFormState();
    }

    public function addQuestion()
    {
        $this->questions[] = ['id' => null, 'text' => '', 'type' => 'text', 'options' => ''];
    }

    public function removeQuestion($index)
    {
        // [MODIFIKASI] Mencegah penghapusan pertanyaan Kelompok (Index 0) dan Infaq (Index 1)
        if ($index === 0 || $index === 1) {
            return;
        }
        unset($this->questions[$index]);
        $this->questions = array_values($this->questions);
    }

    public function create()
    {
        $this->reset(['title', 'description', 'formId', 'isEdit']);
        $this->resetFormState(); // Pastikan pertanyaan paten muncul saat buat baru
        $this->modalOpen = true;
    }

    public function edit($id)
    {
        $this->isEdit = true;
        $this->formId = $id;
        $form = MuslimunForm::with('questions')->findOrFail($id);

        $this->title = $form->title;
        $this->description = $form->description;

        $this->questions = [];
        foreach ($form->questions as $index => $q) {
            $this->questions[] = [
                'id' => $q->id,
                'text' => $q->question_text,
                'type' => $q->question_type,
                'options' => $q->options ? implode(', ', $q->options) : '',
                // Identifikasi pertanyaan paten agar tidak bisa dihapus
                'is_fixed' => ($index === 0 && $q->question_text === 'Kelompok yang diterobos') ||
                              ($index === 1 && str_contains($q->question_text, 'Infaq')),
            ];
        }

        // Fallback 1: Inject kelompok jika tidak ada di index 0
        if (empty($this->questions) || $this->questions[0]['text'] !== 'Kelompok yang diterobos') {
            array_unshift($this->questions, [
                'id' => null,
                'text' => 'Kelompok yang diterobos',
                'type' => 'select',
                'options' => $this->getLocationOptions(), // <-- UBAH BAGIAN INI
                'is_fixed' => true,
            ]);
        }

        // Fallback 2: Inject Infaq jika tidak ada di index 1
        if (count($this->questions) < 2 || ! str_contains($this->questions[1]['text'], 'Infaq')) {
            array_splice($this->questions, 1, 0, [[
                'id' => null,
                'text' => 'Nominal Infaq (Rp)',
                'type' => 'number',
                'options' => '',
                'is_fixed' => true,
            ]]);
        }

        $this->modalOpen = true;
    }

    public function store()
    {
        // [MODIFIKASI] Tambahkan 'number' (dan 'file') ke dalam validasi tipe input
        $this->validate([
            'title' => 'required|string|max:255',
            'questions.*.text' => 'required|string',
            'questions.*.type' => 'required|in:text,textarea,number,radio,checkbox,select,date',
        ]);

        $form = MuslimunForm::create([
            'title' => $this->title,
            'description' => $this->description,
            'status' => 'draft',
        ]);

        $this->saveQuestions($form);

        $this->dispatch('notify', type: 'success', title: 'Berhasil', message: 'Form berhasil dibuat.');
        $this->modalOpen = false;
    }

    public function update()
    {
        // [MODIFIKASI] Tambahkan 'number' (dan 'file') ke dalam validasi tipe input
        $this->validate([
            'title' => 'required',
            'questions.*.text' => 'required',
            'questions.*.type' => 'required|in:text,textarea,number,radio,checkbox,select,date',
        ]);

        $form = MuslimunForm::findOrFail($this->formId);
        $form->update([
            'title' => $this->title,
            'description' => $this->description,
        ]);

        $existingQuestionIds = collect($this->questions)->pluck('id')->filter()->toArray();
        $form->questions()->whereNotIn('id', $existingQuestionIds)->delete();

        $this->saveQuestions($form);

        $this->dispatch('notify', type: 'success', title: 'Berhasil', message: 'Form berhasil diperbarui.');
        $this->modalOpen = false;
    }

    private function saveQuestions($form)
    {
        foreach ($this->questions as $index => $q) {
            $optionsArray = null;
            // Proses opsi jika tipe radio, checkbox, atau select
            if (in_array($q['type'], ['radio', 'checkbox', 'select']) && ! empty($q['options'])) {
                $optionsArray = array_map('trim', explode(',', $q['options']));
            }

            MuslimunQuestion::updateOrCreate(
                ['id' => $q['id'] ?? null],
                [
                    'muslimun_form_id' => $form->id,
                    'question_text' => $q['text'],
                    'question_type' => $q['type'],
                    'options' => $optionsArray,
                    'order' => $index + 1,
                ]
            );
        }
    }

    public function confirmDelete($id)
    {
        $this->deleteId = $id;
        $this->deleteModalOpen = true;
    }

    public function destroy()
    {
        MuslimunForm::findOrFail($this->deleteId)->delete();

        $this->deleteModalOpen = false;
        $this->dispatch('notify', type: 'success', title: 'Terhapus', message: 'Form berhasil dihapus.');
    }

    public function openAssignment($id)
    {
        $this->assignFormId = $id;
        $form = MuslimunForm::with('assignedUsers')->findOrFail($id);
        $this->assignFormTitle = $form->title;
        $this->availableUsers = User::role('admin-bidang')->orderBy('name')->get();
        $this->selectedUserIds = $form->assignedUsers->pluck('id')->map(fn ($id) => (string) $id)->toArray();
        $this->assignModalOpen = true;
    }

    public function saveAssignment()
    {
        $form = MuslimunForm::findOrFail($this->assignFormId);
        $form->assignedUsers()->sync($this->selectedUserIds);
        $status = count($this->selectedUserIds) > 0 ? 'published' : 'draft';
        $form->update(['status' => $status]);

        // --- [TAMBAHAN REAL-TIME] ---
        // Kirim event WebSocket ke semua user yang baru saja ditugaskan
        foreach ($this->selectedUserIds as $userId) {
            broadcast(new \App\Events\FormAssigned($userId, $form->title));
        }
        // -----------------------------

        $this->dispatch('notify', type: 'success', title: 'Berhasil', message: 'Penugasan form diperbarui.');
        $this->assignModalOpen = false;
    }

    public function export($id)
    {
        $form = MuslimunForm::findOrFail($id);

        // Nama file: Judul-Form_Tanggal.xlsx
        $fileName = str($form->title)->slug().'_'.date('Y-m-d').'.xlsx';

        return Excel::download(new MuslimunFormExport($id), $fileName);
    }

    public function render()
    {
        return view('livewire.super-admin.muslimun.form-management', [
            'forms' => MuslimunForm::with('assignedUsers')->latest()->paginate(10),
        ]);
    }
}

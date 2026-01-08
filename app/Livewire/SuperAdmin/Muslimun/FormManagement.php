<?php

namespace App\Livewire\SuperAdmin\Muslimun;

use App\Models\MuslimunForm;
use App\Models\MuslimunQuestion;
use App\Models\User;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('components.layouts.app')]
#[Title('Manajemen Form Muslimun')]
class FormManagement extends Component
{
    use WithPagination;

    // Properties untuk Modal Create/Edit Form
    public $modalOpen = false;

    public $isEdit = false;

    public $formId;

    // Form Header Properties
    public $title;

    public $description;

    // Dynamic Questions Array
    // Structure: [['text' => '', 'type' => 'text', 'options' => '']]
    public $questions = [];

    // ==========================================
    // PROPERTIES BARU UNTUK ASSIGNMENT (PENUGASAN)
    // ==========================================
    public $assignModalOpen = false;

    public $assignFormId;

    public $assignFormTitle;

    public $availableUsers = []; // Daftar user role 'admin-bidang'

    public $selectedUserIds = []; // ID user yang dipilih

    public function mount()
    {
        // Inisialisasi satu pertanyaan kosong saat load (opsional)
        $this->questions = [
            ['id' => null, 'text' => '', 'type' => 'text', 'options' => ''],
        ];
    }

    public function cancel()
    {
        // Tutup semua modal
        $this->modalOpen = false;
        $this->assignModalOpen = false;

        // Reset semua properti agar bersih saat dibuka kembali
        $this->reset([
            'title',
            'description',
            'formId',
            'isEdit',
            'assignFormId',
            'assignFormTitle',
            'availableUsers',
            'selectedUserIds',
        ]);

        // Reset pertanyaan ke default (1 pertanyaan kosong)
        $this->questions = [
            ['text' => '', 'type' => 'text', 'options' => ''],
        ];
    }

    // ==========================================
    // LOGIKA BUILDER FORM (EXISTING)
    // ==========================================

    public function addQuestion()
    {
        $this->questions[] = ['id' => null, 'text' => '', 'type' => 'text', 'options' => ''];
    }

    public function removeQuestion($index)
    {
        unset($this->questions[$index]);
        $this->questions = array_values($this->questions); // Re-index array
    }

    public function create()
    {
        $this->reset(['title', 'description', 'formId', 'isEdit', 'questions']);
        $this->questions = [
            ['text' => '', 'type' => 'text', 'options' => ''],
        ];
        $this->modalOpen = true;
    }

    public function edit($id)
    {
        $this->isEdit = true;
        $this->formId = $id;
        $form = MuslimunForm::with('questions')->findOrFail($id);

        $this->title = $form->title;
        $this->description = $form->description;

        // Load existing questions
        $this->questions = [];
        foreach ($form->questions as $q) {
            $this->questions[] = [
                'id' => $q->id, // PENTING: Simpan ID lama
                'text' => $q->question_text,
                'type' => $q->question_type,
                'options' => $q->options ? implode(', ', $q->options) : '',
            ];
        }

        $this->modalOpen = true;
    }

    public function store()
    {
        $this->validate([
            'title' => 'required|string|max:255',
            'questions.*.text' => 'required|string',
            'questions.*.type' => 'required|in:text,textarea,radio,checkbox',
        ]);

        // 1. Simpan Header Form
        $form = MuslimunForm::create([
            'title' => $this->title,
            'description' => $this->description,
            'status' => 'draft',
        ]);

        // 2. Simpan Pertanyaan
        foreach ($this->questions as $index => $q) {
            $optionsArray = null;
            if (in_array($q['type'], ['radio', 'checkbox']) && ! empty($q['options'])) {
                $optionsArray = array_map('trim', explode(',', $q['options']));
            }

            MuslimunQuestion::create([
                'muslimun_form_id' => $form->id,
                'question_text' => $q['text'],
                'question_type' => $q['type'],
                'options' => $optionsArray,
                'order' => $index + 1,
            ]);
        }

        $this->dispatch('notify', type: 'success', title: 'Berhasil', message: 'Form berhasil dibuat.');
        $this->modalOpen = false;
    }

    public function update()
    {
        $this->validate([
            'title' => 'required',
            'questions.*.text' => 'required',
        ]);

        $form = MuslimunForm::findOrFail($this->formId);
        $form->update([
            'title' => $this->title,
            'description' => $this->description,
        ]);

        // 1. Kumpulkan ID pertanyaan yang masih ada di form (yang tidak dihapus user)
        $existingQuestionIds = collect($this->questions)
            ->pluck('id')
            ->filter() // Ambil yang tidak null
            ->toArray();

        // 2. Hapus pertanyaan di database yang TIDAK ada di list UI (artinya dihapus oleh user saat edit)
        // Ini aman karena kita hanya menghapus pertanyaan yang memang dibuang user.
        $form->questions()->whereNotIn('id', $existingQuestionIds)->delete();

        // 3. Loop untuk Update atau Create
        foreach ($this->questions as $index => $q) {
            $optionsArray = null;
            if (in_array($q['type'], ['radio', 'checkbox']) && ! empty($q['options'])) {
                $optionsArray = array_map('trim', explode(',', $q['options']));
            }

            // Gunakan updateOrCreate berdasarkan ID
            MuslimunQuestion::updateOrCreate(
                ['id' => $q['id']], // Jika ID ada, update. Jika null, create baru.
                [
                    'muslimun_form_id' => $form->id,
                    'question_text' => $q['text'],
                    'question_type' => $q['type'],
                    'options' => $optionsArray,
                    'order' => $index + 1,
                ]
            );
        }

        $this->dispatch('notify', type: 'success', title: 'Berhasil', message: 'Form berhasil diperbarui.');
        $this->modalOpen = false;
    }

    public function delete($id)
    {
        MuslimunForm::findOrFail($id)->delete();
        $this->dispatch('notify', type: 'success', title: 'Terhapus', message: 'Form berhasil dihapus.');
    }

    // ==========================================
    // LOGIKA BARU: ASSIGNMENT KE ANGGOTA BIDANG
    // ==========================================

    public function openAssignment($id)
    {
        $this->assignFormId = $id;

        // Eager load assignedUsers untuk performa
        $form = MuslimunForm::with('assignedUsers')->findOrFail($id);

        $this->assignFormTitle = $form->title;

        // Ambil User yang memiliki role 'admin-bidang' (sesuai sidebar.blade.php)
        // Pastikan Spatie Permission terinstall dengan benar
        $this->availableUsers = User::role('anggota-bidang')->orderBy('name')->get();

        // Ambil ID user yang sudah ter-assign sebelumnya dan convert ke string (untuk wire:model checkbox)
        $this->selectedUserIds = $form->assignedUsers->pluck('id')->map(fn ($id) => (string) $id)->toArray();

        $this->assignModalOpen = true;
    }

    public function saveAssignment()
    {
        $form = MuslimunForm::findOrFail($this->assignFormId);

        // Sync data pivot: Hapus yang lama, masukkan yang baru terpilih
        // assignedUsers() harus didefinisikan di Model MuslimunForm (belongsToMany)
        $form->assignedUsers()->sync($this->selectedUserIds);

        // Logika tambahan: Jika ada user yang ditugaskan, ubah status ke 'published', jika kosong kembalikan ke 'draft'
        // (Bisa disesuaikan dengan kebutuhan Anda)
        $status = count($this->selectedUserIds) > 0 ? 'published' : 'draft';
        $form->update(['status' => $status]);

        $this->dispatch('notify', type: 'success', title: 'Berhasil', message: 'Penugasan form diperbarui.');
        $this->assignModalOpen = false;
    }

    public function render()
    {
        return view('livewire.super_admin.muslimun.form-management', [
            // Eager load assignedUsers untuk ditampilkan di tabel (hindari N+1 query)
            'forms' => MuslimunForm::with('assignedUsers')->latest()->paginate(10),
        ]);
    }
}

<?php

namespace App\Livewire\Content;

use App\Models\Agenda;
use Livewire\Component;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\WithPagination;

#[Layout('components.layouts.app')]
#[Title('Agenda Management')]
class AgendaManagement extends Component
{
    use WithPagination;

    // Properti Form
    public $title;
    public $date;
    public $time;
    public $type = 'agenda';
    public $description;

    // Properti State
    public $agendaId;
    public $isEdit = false;
    public $modalOpen = false;

    // Validasi
    protected $rules = [
        'title' => 'required|string|max:255',
        'date' => 'required|date',
        'time' => 'required|string|max:50',
        'type' => 'required|in:agenda,pengumuman',
        'description' => 'required|string',
    ];

    public function render()
    {
        return view('livewire.super-admin.content.agenda-management', [
            // Urutkan Tanggal (Terbaru ke Terlama),
            // Jika tanggal sama, urutkan Waktu (Pagi ke Malam)
            'agendas' => Agenda::orderBy('date', 'desc')
                ->orderBy('time', 'asc')
                ->paginate(10)
        ]);
    }

    public function create()
    {
        $this->resetForm();
        $this->isEdit = false;
        $this->modalOpen = true;
    }

    public function store()
    {
        $this->validate();

        Agenda::create([
            'title' => $this->title,
            'date' => $this->date,
            'time' => $this->time,
            'type' => $this->type,
            'description' => $this->description,
        ]);

        $this->modalOpen = false;
        $this->dispatch('notify', message: 'Agenda berhasil dibuat!'); // Asumsi ada listener notifikasi
    }

    public function edit($id)
    {
        $agenda = Agenda::findOrFail($id);

        $this->agendaId = $agenda->id;
        $this->title = $agenda->title;
        // Format tanggal untuk input type="date" HTML (Y-m-d)
        $this->date = $agenda->date->format('Y-m-d');
        $this->time = $agenda->time;
        $this->type = $agenda->type;
        $this->description = $agenda->description;

        $this->isEdit = true;
        $this->modalOpen = true;
    }

    public function update()
    {
        $this->validate();

        $agenda = Agenda::findOrFail($this->agendaId);
        $agenda->update([
            'title' => $this->title,
            'date' => $this->date,
            'time' => $this->time,
            'type' => $this->type,
            'description' => $this->description,
        ]);

        $this->modalOpen = false;
        $this->dispatch('notify', message: 'Agenda berhasil diperbarui!');
    }

    public function delete($id)
    {
        Agenda::findOrFail($id)->delete();
        $this->dispatch('notify', message: 'Agenda berhasil dihapus!');
    }

    public function cancel()
    {
        $this->modalOpen = false;
        $this->resetForm();
    }

    private function resetForm()
    {
        $this->reset(['title', 'date', 'time', 'type', 'description', 'agendaId', 'isEdit']);
    }
}

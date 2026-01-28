<?php

namespace App\Livewire\Content;

use App\Models\Gallery;
use App\Models\GalleryImage;
use Illuminate\Support\Facades\Storage;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;

#[Layout('components.layouts.app')]
#[Title('Gallery Management')]
class GalleryManagement extends Component
{
    use WithFileUploads, WithPagination;

    // --- FORM PROPERTIES ---
    public $title;

    public $date;

    public $category = 'kegiatan';

    public $description;

    // Array Utama: Menampung semua foto baru yang sudah diproses dari input sementara
    public $photos = [];

    // Array Sementara: Terikat langsung ke input file (wire:model="uploads")
    // Digunakan agar foto yang dipilih sebelumnya tidak tertimpa
    public $uploads = [];

    // --- STATE UTAMA ---
    public $galleryId;

    public $existingPhotos = []; // Collection foto lama dari DB

    public $modalOpen = false;

    public $isEdit = false;

    // --- STATE FITUR TAMBAHAN ---
    public $previewModalOpen = false;

    public $viewModalOpen = false;

    public $selectedGallery = null;

    public $photoIdToDelete = null;

    public $confirmDeletePhotoModalOpen = false;

    public $zoomModalOpen = false;

    public $zoomedImageUrl = null;

    // Array Antrian Hapus: Menyimpan ID foto lama yang ditandai untuk dihapus
    public $photosToDelete = [];

    // --- VALIDATION RULES ---
    protected $rules = [
        'title' => 'required|string|max:255',
        'date' => 'required|date',
        'category' => 'required|in:kegiatan,pengajian,sosial',
        'description' => 'nullable|string',
        'photos' => 'array',
        'photos.*' => 'image|mimes:jpg,jpeg,png,webp|max:2048', // Max 2MB
    ];

    // --- LIFECYCLE HOOKS ---

    // Berjalan otomatis setiap kali user selesai memilih file di input
    public function updatedUploads()
    {
        foreach ($this->uploads as $upload) {
            // 1. Buat Validator Manual untuk file ini
            $validator = \Illuminate\Support\Facades\Validator::make(
                ['file' => $upload],
                [
                    'file' => 'mimes:jpg,jpeg,png,webp|max:2048',
                ],
                [
                    'file.max' => 'File ":attribute" terlalu besar (Max 2MB).',
                    'file.mimes' => 'Format file ":attribute" tidak didukung.',
                ]
            );

            // 2. Cek apakah validasi gagal
            if ($validator->fails()) {
                // Ambil pesan error pertama
                $errorMessage = $validator->errors()->first('file');

                // Ganti :attribute dengan nama file asli agar user tahu file mana yang salah
                $finalMessage = str_replace(':attribute', $upload->getClientOriginalName(), $errorMessage);

                // Kirim Notifikasi Error
                $this->dispatch('notify', variant: 'danger', message: $finalMessage);

                // Skip loop (file ini TIDAK dimasukkan ke array photos)
                continue;
            }

            // 3. Jika Valid, masukkan ke array utama
            $this->photos[] = $upload;
        }

        // 4. Reset input file sementara
        $this->reset('uploads');
    }

    public function render()
    {
        return view('livewire.super-admin.content.gallery-management', [
            'galleries' => Gallery::with('images')
                ->orderBy('date', 'desc')       // Prioritas 1: Sesuai Tanggal Acara (Terbaru)
                ->orderBy('created_at', 'desc') // Prioritas 2: Sesuai Waktu Upload (Jika tanggal sama)
                ->paginate(10),
        ]);
    }

    // --- CRUD OPERASI UTAMA ---

    public function create()
    {
        $this->resetForm();
        $this->isEdit = false;
        $this->modalOpen = true;
    }

    public function store()
    {
        $this->validate();

        // Simpan Galeri
        $gallery = Gallery::create([
            'title' => $this->title,
            'date' => $this->date,
            'category' => $this->category,
            'description' => $this->description,
        ]);

        // Proses Upload Foto Baru
        if (! empty($this->photos)) {
            foreach ($this->photos as $photo) {
                $path = $photo->store('gallery-uploads', 'public');
                $gallery->images()->create(['image_path' => $path]);
            }
        }

        $this->modalOpen = false;
        $this->dispatch('notify', message: 'Galeri berhasil dibuat!');
    }

    public function edit($id)
    {
        $this->reset(['photos', 'uploads']);
        
        $gallery = Gallery::with('images')->findOrFail($id);

        $this->galleryId = $gallery->id;
        $this->title = $gallery->title;
        $this->date = $gallery->date->format('Y-m-d');
        $this->category = $gallery->category;
        $this->description = $gallery->description;

        // Load foto lama ke state
        $this->existingPhotos = $gallery->images;

        // Pastikan antrian hapus kosong saat mulai edit
        $this->photosToDelete = [];

        $this->isEdit = true;
        $this->modalOpen = true;
    }

    public function update()
    {
        $this->validate([
            'title' => 'required|string|max:255',
            'date' => 'required|date',
            'category' => 'required|in:kegiatan,pengajian,sosial',
            'description' => 'nullable|string',
            'photos.*' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:10240',
        ]);

        $gallery = Gallery::findOrFail($this->galleryId);

        $gallery->update([
            'title' => $this->title,
            'date' => $this->date,
            'category' => $this->category,
            'description' => $this->description,
        ]);

        // 1. EKSEKUSI PENGHAPUSAN (Hanya yang ada di antrian)
        if (! empty($this->photosToDelete)) {
            $imagesToDelete = GalleryImage::whereIn('id', $this->photosToDelete)->get();

            foreach ($imagesToDelete as $img) {
                if (Storage::disk('public')->exists($img->image_path)) {
                    Storage::disk('public')->delete($img->image_path);
                }
                $img->delete();
            }
        }

        // 2. EKSEKUSI UPLOAD FOTO BARU
        if (! empty($this->photos)) {
            foreach ($this->photos as $photo) {
                $path = $photo->store('gallery-uploads', 'public');
                $gallery->images()->create(['image_path' => $path]);
            }
        }

        $this->reset(['photos', 'uploads']);
        $this->modalOpen = false;
        $this->dispatch('notify', message: 'Galeri berhasil diperbarui!');

        // Refresh Modal View jika sedang terbuka di background
        if ($this->viewModalOpen && $this->selectedGallery) {
            $this->selectedGallery->refresh();
        }
    }

    public function delete($id)
    {
        $gallery = Gallery::with('images')->findOrFail($id);

        foreach ($gallery->images as $image) {
            if (Storage::disk('public')->exists($image->image_path)) {
                Storage::disk('public')->delete($image->image_path);
            }
        }

        $gallery->delete();
        $this->dispatch('notify', message: 'Galeri dihapus permanen.');
    }

    // --- FITUR VIEW DETAIL ---

    public function view($id)
    {
        $this->selectedGallery = Gallery::with('images')->findOrFail($id);
        $this->viewModalOpen = true;
    }

    // --- FITUR MANAJEMEN FOTO SEMENTARA (UPLOAD BARU) ---

    public function removePhoto($index)
    {
        if (isset($this->photos[$index])) {
            unset($this->photos[$index]);
            $this->photos = array_values($this->photos); // Re-index array
        }

        if (empty($this->photos)) {
            $this->previewModalOpen = false;
        }
    }

    // --- FITUR HAPUS FOTO LAMA (LOGIKA TUNDA HAPUS) ---

    public function confirmDeletePhoto($imageId)
    {
        $this->photoIdToDelete = $imageId;
        $this->confirmDeletePhotoModalOpen = true;
    }

    public function deletePhotoConfirmed()
    {
        if ($this->photoIdToDelete) {
            // 1. Masukkan ke antrian hapus
            $this->photosToDelete[] = $this->photoIdToDelete;

            // 2. Sembunyikan dari tampilan UI (Visual saja)
            $this->existingPhotos = $this->existingPhotos->reject(function ($photo) {
                return $photo->id == $this->photoIdToDelete;
            });
        }

        $this->confirmDeletePhotoModalOpen = false;
        $this->photoIdToDelete = null;
    }

    // --- RESET & CANCEL ---

    public function cancel()
    {
        $this->modalOpen = false;

        // Reset input form, termasuk antrian hapus
        // Ini kuncinya: karena photosToDelete direset, foto tidak jadi dihapus
        $this->reset([
            'title',
            'date',
            'category',
            'description',
            'photos',
            'uploads',
            'existingPhotos',
            'galleryId',
            'isEdit',
            'previewModalOpen',
            'photosToDelete',
        ]);

        if ($this->viewModalOpen) {
            // Biarkan modal view tetap terbuka
        } else {
            $this->reset(['selectedGallery', 'viewModalOpen']);
        }
    }

    public function openZoom($imageUrl)
    {
        $this->zoomedImageUrl = $imageUrl;
        $this->zoomModalOpen = true;
    }

    private function resetForm()
    {
        $this->reset([
            'title',
            'date',
            'category',
            'description',
            'photos',
            'uploads',
            'existingPhotos',
            'galleryId',
            'isEdit',
            'previewModalOpen',
            'viewModalOpen',
            'selectedGallery',
            'confirmDeletePhotoModalOpen',
            'photoIdToDelete',
            'zoomModalOpen',
            'zoomedImageUrl',
            'photosToDelete',
        ]);
    }
}

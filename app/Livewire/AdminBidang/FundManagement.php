<?php

namespace App\Livewire\AdminBidang;

use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\On;
use Livewire\Component;
use Livewire\WithPagination;
use App\Models\MuslimunForm;
use App\Models\MuslimunResponse;
use App\Exports\InfaqExport;
use Maatwebsite\Excel\Facades\Excel;

#[Layout('components.layouts.app')]
#[Title('Pengelolaan Dana Infaq')]
class FundManagement extends Component
{
    use WithPagination;

    public $search = '';
    public $formId = null;

    public function mount()
    {
        // Set default ke 'all' untuk menampilkan semua infaq
        $this->formId = 'all';
    }

    public function updatedSearch()
    {
        $this->resetPage();
    }

    public function selectForm($id)
    {
        $this->formId = $id === '' ? 'all' : $id;
        $this->resetPage();
    }

    #[On('echo-private:fund-management,.FundUpdated')]
    public function refreshData()
    {
        $this->dispatch('notify', type: 'success', title: 'Dana Infaq Terkini!', message: 'Ada laporan infaq baru yang masuk atau diubah.');
        $this->resetPage();
    }

    public function exportForm($formId)
    {
        $form = MuslimunForm::findOrFail($formId);
        $filename = 'Infaq_' . $form->title . '_' . now()->format('d-m-Y') . '.xlsx';

        return Excel::download(new InfaqExport($formId), $filename);
    }

    public function exportAllForms()
    {
        $filename = 'Infaq_Semua_Form_' . now()->format('d-m-Y') . '.xlsx';

        return Excel::download(new InfaqExport(null), $filename);
    }

    public function render()
    {
        $forms = MuslimunForm::where('status', 'published')
            ->whereHas('questions', function ($q) {
                $q->where('question_text', 'like', '%Infaq%');
            })
            ->with(['questions', 'muslimunResponses.user'])
            ->orderBy('created_at', 'desc')
            ->get();

        $selectedForm = null;
        $infaqData = collect();
        $totalInfaq = 0;

        // Jika formId adalah 'all', tampilkan semua infaq dari semua form
        if ($this->formId === 'all') {
            $selectedForm = null; // Tidak ada form yang dipilih

            // Query semua infaq dari semua form yang punya pertanyaan infaq
            $infaqQuestionIds = [];
            foreach ($forms as $form) {
                $infaqQuestion = $form->questions()
                    ->where('question_text', 'like', '%Infaq%')
                    ->first();
                if ($infaqQuestion) {
                    $infaqQuestionIds[] = $infaqQuestion->id;
                }
            }

            if (!empty($infaqQuestionIds)) {
                // Query dengan pagination
                $infaqData = MuslimunResponse::with(['user', 'form'])
                    ->whereHas('answers', function ($q) use ($infaqQuestionIds) {
                        $q->whereIn('muslimun_question_id', $infaqQuestionIds);
                    })
                    ->with(['answers' => function ($q) use ($infaqQuestionIds) {
                        $q->whereIn('muslimun_question_id', $infaqQuestionIds);
                    }])
                    ->when($this->search, function ($q) {
                        $q->whereHas('user', function ($u) {
                            $u->where('name', 'like', '%' . $this->search . '%');
                        });
                    })
                    ->latest()
                    ->paginate(15);

                // Hitung total infaq dari semua form
                $totalInfaq = MuslimunResponse::whereHas('answers', function ($q) use ($infaqQuestionIds) {
                    $q->whereIn('muslimun_question_id', $infaqQuestionIds);
                })
                ->with(['answers' => function ($q) use ($infaqQuestionIds) {
                    $q->whereIn('muslimun_question_id', $infaqQuestionIds);
                }])
                ->get()
                ->sum(function ($response) {
                    $answer = $response->answers->first();
                    return $answer ? (int) $answer->answer_value : 0;
                });
            } else {
                $infaqData = collect();
                $totalInfaq = 0;
            }
        }
        // Jika formId dipilih (bukan 'all')
        elseif ($this->formId) {
            $selectedForm = $forms->find($this->formId);

            if ($selectedForm) {
                $infaqQuestion = $selectedForm->questions()
                    ->where('question_text', 'like', '%Infaq%')
                    ->first();

                if ($infaqQuestion) {
                    $infaqData = MuslimunResponse::where('muslimun_form_id', $selectedForm->id)
                        ->with(['user'])
                        ->whereHas('answers', function ($q) use ($infaqQuestion) {
                            $q->where('muslimun_question_id', $infaqQuestion->id);
                        })
                        ->with(['answers' => function ($q) use ($infaqQuestion) {
                            $q->where('muslimun_question_id', $infaqQuestion->id);
                        }])
                        ->when($this->search, function ($q) {
                            $q->whereHas('user', function ($u) {
                                $u->where('name', 'like', '%' . $this->search . '%');
                            });
                        })
                        ->latest()
                        ->paginate(15);

                    $totalInfaq = MuslimunResponse::where('muslimun_form_id', $selectedForm->id)
                        ->whereHas('answers', function ($q) use ($infaqQuestion) {
                            $q->where('muslimun_question_id', $infaqQuestion->id);
                        })
                        ->with(['answers' => function ($q) use ($infaqQuestion) {
                            $q->where('muslimun_question_id', $infaqQuestion->id);
                        }])
                        ->get()
                        ->sum(function ($response) {
                            $answer = $response->answers->first();
                            return $answer ? (int) $answer->answer_value : 0;
                        });
                }
            }
        }

        $totalAllForms = 0;
        $totalResponses = 0;

        foreach ($forms as $form) {
            $infaqQ = $form->questions()->where('question_text', 'like', '%Infaq%')->first();
            if ($infaqQ) {
                $formTotal = MuslimunResponse::where('muslimun_form_id', $form->id)
                    ->whereHas('answers', function ($q) use ($infaqQ) {
                        $q->where('muslimun_question_id', $infaqQ->id);
                    })
                    ->with(['answers' => function ($q) use ($infaqQ) {
                        $q->where('muslimun_question_id', $infaqQ->id);
                    }])
                    ->get()
                    ->sum(function ($response) {
                        $answer = $response->answers->first();
                        return $answer ? (int) $answer->answer_value : 0;
                    });

                $totalAllForms += $formTotal;
                $totalResponses += MuslimunResponse::where('muslimun_form_id', $form->id)
                    ->whereHas('answers', function ($q) use ($infaqQ) {
                        $q->where('muslimun_question_id', $infaqQ->id);
                    })->count();
            }
        }

        return view('livewire.admin-bidang.dana.fund-management', [
            'forms' => $forms,
            'selectedForm' => $selectedForm,
            'infaqData' => $infaqData,
            'totalInfaq' => $totalInfaq,
            'totalAllForms' => $totalAllForms,
            'totalResponses' => $totalResponses,
        ]);
    }
}

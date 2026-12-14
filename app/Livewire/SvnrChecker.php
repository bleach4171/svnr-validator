<?php

namespace App\Livewire;

use App\Models\SvnrValidation;
use App\Rules\Svnr;
use Illuminate\Support\Facades\Validator;
use Livewire\Component;
use Livewire\WithPagination;

class SvnrChecker extends Component
{
    use WithPagination;

    public string $svnr = '';

    public string $birthdate = '';

    public ?int $qrEntryId = null;

    public function updated(): void
    {
        $this->qrEntryId = null;

        // Beim Tippen nur ausgefüllte Felder prüfen, sonst steht sofort "Bitte ... eingeben" da.
        // Hier wird nichts gespeichert, das passiert erst in check().
        $filled = array_filter($this->only(['svnr', 'birthdate']), fn ($value) => $value !== '');
        $this->setErrorBag($this->validator($filled)->errors());
    }

    public function check(): void
    {
        $this->qrEntryId = null;

        $validator = $this->validator($this->only(['svnr', 'birthdate']));
        $this->setErrorBag($validator->errors());

        if ($this->svnr === '' || $this->birthdate === '') {
            return;
        }

        $entry = SvnrValidation::create([
            'svnr' => $this->svnr,
            'birthdate' => $this->birthdate,
            'is_valid' => $validator->passes(),
        ]);

        if ($entry->is_valid) {
            $entry->update(['qr_data' => $entry->makeQrData()]);
            $this->qrEntryId = $entry->id;
        }

        $this->resetPage();
    }

    public function showQr(int $id): void
    {
        $this->qrEntryId = SvnrValidation::where('is_valid', true)->findOrFail($id)->id;
    }

    public function render()
    {
        return view('livewire.svnr-checker', [
            'qrEntry' => $this->qrEntryId ? SvnrValidation::find($this->qrEntryId) : null,
            'history' => SvnrValidation::latest()->latest('id')->paginate(10),
        ]);
    }

    private function validator(array $data): \Illuminate\Validation\Validator
    {
        $rules = [
            'svnr' => ['required', new Svnr($this->birthdate)],
            'birthdate' => ['required', 'date_format:d.m.Y', 'after:31.12.1899', 'before_or_equal:today'],
        ];

        return Validator::make($data, array_intersect_key($rules, $data), [
            'svnr.required' => 'Bitte eine SVNR eingeben.',
            'birthdate.required' => 'Bitte ein Geburtsdatum eingeben.',
            'birthdate.date_format' => 'Das Geburtsdatum muss im Format TT.MM.JJJJ sein.',
            'birthdate.after' => 'Das Geburtsdatum muss nach 1900 liegen.',
            'birthdate.before_or_equal' => 'Das Geburtsdatum darf nicht in der Zukunft liegen.',
        ]);
    }
}

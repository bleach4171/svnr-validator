<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SvnrValidation extends Model
{
    protected $fillable = ['svnr', 'birthdate', 'is_valid', 'qr_data'];

    protected function casts(): array
    {
        return [
            'is_valid' => 'boolean',
        ];
    }

    public function makeQrData(): string
    {
        return implode("\n", [
            'SVNR: '.$this->svnr,
            'Geburtsdatum: '.$this->birthdate,
            'Validiert am: '.$this->created_at->format('d.m.Y H:i:s'),
            'Status: '.($this->is_valid ? 'gültig' : 'ungültig'),
        ]);
    }
}

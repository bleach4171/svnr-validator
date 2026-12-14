<?php

namespace App\Rules;

use Closure;
use DateTimeImmutable;
use Illuminate\Contracts\Validation\ValidationRule;

class Svnr implements ValidationRule
{
    // Gewichte für die Stellen 1 bis 10. Die 4. Stelle ist die Prüfziffer selbst und zählt nicht mit.
    private const WEIGHTS = [3, 7, 9, 0, 5, 8, 4, 2, 1, 6];

    public function __construct(private string $birthdate = '')
    {
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $svnr = (string) $value;

        $error = $this->formatError($svnr)
            ?? $this->checkDigitError($svnr)
            ?? $this->birthdateError($svnr);

        if ($error) {
            $fail($error);
        }
    }

    private function formatError(string $svnr): ?string
    {
        if (! ctype_digit($svnr)) {
            return 'Format: Die SVNR darf nur Ziffern enthalten.';
        }

        if (strlen($svnr) !== 10) {
            return 'Format: Die SVNR muss genau 10 Ziffern haben.';
        }

        if ($svnr[0] === '0') {
            return 'Format: Die Laufnummer darf nicht mit 0 beginnen.';
        }

        return null;
    }

    private function checkDigitError(string $svnr): ?string
    {
        $sum = 0;
        foreach (self::WEIGHTS as $position => $weight) {
            $sum += (int) $svnr[$position] * $weight;
        }

        $checkDigit = $sum % 11;

        // Bei Rest 10 gibt es keine einstellige Prüfziffer, so eine Nummer wird nie vergeben
        if ($checkDigit === 10) {
            return 'Prüfziffer: Die Berechnung ergibt Rest 10, die SVNR ist ungültig.';
        }

        if ($checkDigit !== (int) $svnr[3]) {
            return 'Prüfziffer: Die 4. Stelle passt nicht zur Berechnung.';
        }

        return null;
    }

    private function birthdateError(string $svnr): ?string
    {
        $month = (int) substr($svnr, 6, 2);

        if ($month < 1 || $month > 15) {
            return 'Geburtsdatum: Der Monat in der SVNR ist ungültig.';
        }

        // Ohne gültiges Geburtsdatum kann nicht verglichen werden, das Feld hat eigene Regeln
        $date = DateTimeImmutable::createFromFormat('!d.m.Y', $this->birthdate);
        if (! $date || $date->format('d.m.Y') !== $this->birthdate) {
            return null;
        }

        // Nur das zweistellige Jahr wird verglichen. Das Jahrhundert kommt aus dem eingegebenen Datum,
        // deshalb passen auch über 100-Jährige (z.B. 1925 und 2025 haben beide "25").
        if (substr($svnr, 4, 2) !== $date->format('d') || substr($svnr, 8, 2) !== $date->format('y')) {
            return 'Geburtsdatum: Das Datum in der SVNR passt nicht zum Geburtsdatum.';
        }

        // Monate 13 bis 15 sind Überlauf-Monate. Sie werden vergeben, wenn an einem Tag mehr als 999
        // Laufnummern gebraucht werden. Der echte Monat steht dann nicht in der SVNR.
        if ($month <= 12 && $month !== (int) $date->format('n')) {
            return 'Geburtsdatum: Der Monat in der SVNR passt nicht zum Geburtsdatum.';
        }

        return null;
    }
}

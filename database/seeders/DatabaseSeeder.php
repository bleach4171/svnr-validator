<?php

namespace Database\Seeders;

use App\Models\SvnrValidation;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $examples = [
            ['1237010180', '01.01.1980', true],  // Beispiel aus der Angabe
            ['4567151385', '15.06.1985', true],  // Überlauf-Monat 13
            ['7890240525', '24.05.1925', true],  // Person ist über 100 Jahre alt
            ['1238010180', '01.01.1980', false], // falsche Prüfziffer
            ['1000010180', '01.01.1980', false], // Prüfziffer-Berechnung ergibt Rest 10
            ['1237010180', '02.01.1980', false], // Geburtsdatum passt nicht
        ];

        foreach ($examples as $index => [$svnr, $birthdate, $isValid]) {
            $entry = new SvnrValidation([
                'svnr' => $svnr,
                'birthdate' => $birthdate,
                'is_valid' => $isValid,
            ]);
            $entry->created_at = now()->subMinutes(count($examples) - $index);
            $entry->save();

            if ($isValid) {
                $entry->update(['qr_data' => $entry->makeQrData()]);
            }
        }
    }
}

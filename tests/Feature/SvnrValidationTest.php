<?php

namespace Tests\Feature;

use App\Livewire\SvnrChecker;
use App\Models\SvnrValidation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class SvnrValidationTest extends TestCase
{
    use RefreshDatabase;

    public static function validCases(): array
    {
        return [
            'Beispiel aus der Angabe' => ['1237010180', '01.01.1980'],
            'Überlauf-Monat 13' => ['4567151385', '15.06.1985'],
            'über 100 Jahre alt' => ['7890240525', '24.05.1925'],
        ];
    }

    public static function invalidCases(): array
    {
        return [
            'Buchstaben' => ['12a7010180', '01.01.1980', 'svnr', 'nur Ziffern'],
            'zu kurz' => ['123701018', '01.01.1980', 'svnr', 'genau 10 Ziffern'],
            'Laufnummer beginnt mit 0' => ['0237010180', '01.01.1980', 'svnr', 'nicht mit 0 beginnen'],
            'falsche Prüfziffer' => ['1238010180', '01.01.1980', 'svnr', 'passt nicht zur Berechnung'],
            'Rest 10' => ['1000010180', '01.01.1980', 'svnr', 'Rest 10'],
            'Monat 16 gibt es nicht' => ['4562151685', '15.06.1985', 'svnr', 'Monat in der SVNR ist ungültig'],
            'anderer Tag' => ['1237010180', '02.01.1980', 'svnr', 'passt nicht zum Geburtsdatum'],
            'anderer Monat' => ['1237010180', '01.02.1980', 'svnr', 'Monat in der SVNR passt nicht'],
            'anderes Jahr' => ['1237010180', '01.01.1981', 'svnr', 'passt nicht zum Geburtsdatum'],
            'Geburtsdatum in der Zukunft' => ['1237010199', '01.01.2099', 'birthdate', 'nicht in der Zukunft'],
            'falsches Datumsformat' => ['1237010180', '1.1.1980', 'birthdate', 'TT.MM.JJJJ'],
            'Datum gibt es nicht' => ['1237010180', '31.02.1980', 'birthdate', 'TT.MM.JJJJ'],
        ];
    }

    #[DataProvider('validCases')]
    public function test_valid_svnr_is_saved_with_qr_code(string $svnr, string $birthdate): void
    {
        Livewire::test(SvnrChecker::class)
            ->set('svnr', $svnr)
            ->set('birthdate', $birthdate)
            ->assertHasNoErrors()
            ->assertSee('Die Eingabe ist gültig.')
            ->call('check')
            ->assertHasNoErrors()
            ->assertSeeHtml('<svg')
            ->assertSeeHtml('width="300"');

        $entry = SvnrValidation::sole();
        $this->assertTrue($entry->is_valid);
        $this->assertSame($svnr, $entry->svnr);
        $this->assertStringContainsString("SVNR: $svnr", $entry->qr_data);
        $this->assertStringContainsString("Geburtsdatum: $birthdate", $entry->qr_data);
        $this->assertStringContainsString('Validiert am: '.$entry->created_at->format('d.m.Y H:i:s'), $entry->qr_data);
        $this->assertStringContainsString('Status: gültig', $entry->qr_data);
    }

    #[DataProvider('invalidCases')]
    public function test_invalid_input_shows_error_and_is_saved_without_qr_code(
        string $svnr,
        string $birthdate,
        string $field,
        string $message,
    ): void {
        Livewire::test(SvnrChecker::class)
            ->set('svnr', $svnr)
            ->set('birthdate', $birthdate)
            ->assertHasErrors($field)
            ->assertSee($message)
            ->call('check')
            ->assertHasErrors($field)
            ->assertSet('qrEntryId', null)
            ->assertDontSeeHtml('<svg');

        $entry = SvnrValidation::sole();
        $this->assertFalse($entry->is_valid);
        $this->assertNull($entry->qr_data);
    }

    public function test_typing_validates_live_without_saving(): void
    {
        Livewire::test(SvnrChecker::class)
            ->set('svnr', '12a')
            ->assertHasErrors('svnr')
            ->assertHasNoErrors('birthdate')
            ->set('svnr', '1237010180')
            ->assertHasNoErrors()
            ->set('birthdate', '02.01.1980')
            ->assertHasErrors('svnr')
            ->set('birthdate', '01.01.1980')
            ->assertHasNoErrors();

        $this->assertDatabaseCount('svnr_validations', 0);
    }

    public function test_empty_form_is_not_saved(): void
    {
        Livewire::test(SvnrChecker::class)
            ->call('check')
            ->assertHasErrors(['svnr', 'birthdate']);

        $this->assertDatabaseCount('svnr_validations', 0);
    }
}

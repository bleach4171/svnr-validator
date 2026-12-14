<?php

namespace Tests\Feature;

use App\Livewire\SvnrChecker;
use App\Models\SvnrValidation;
use App\Rules\Svnr;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Validator;
use Livewire\Livewire;
use Tests\TestCase;

class HistoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_page_loads(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('SVNR-Checker')
            ->assertSeeLivewire(SvnrChecker::class);
    }

    public function test_history_shows_newest_first(): void
    {
        $this->travelTo(now()->subHour());
        $this->checkSvnr('1237010180', '01.01.1980');
        $this->travelBack();
        $this->checkSvnr('4567151385', '15.06.1985');

        Livewire::test(SvnrChecker::class)
            ->assertSeeInOrder(['4567151385', '1237010180']);
    }

    public function test_qr_button_is_disabled_for_invalid_entries(): void
    {
        $this->checkSvnr('1238010180', '01.01.1980');

        Livewire::test(SvnrChecker::class)
            ->assertSee('ungültig')
            ->assertSeeHtml('disabled title="Nur für gültige Einträge"')
            ->assertDontSeeHtml('wire:click="showQr(');
    }

    public function test_qr_code_from_history_can_be_shown_again(): void
    {
        $this->checkSvnr('1237010180', '01.01.1980');
        $entry = SvnrValidation::sole();

        Livewire::test(SvnrChecker::class)
            ->assertDontSeeHtml('<svg')
            ->assertSeeHtml('wire:click="showQr('.$entry->id.')"')
            ->call('showQr', $entry->id)
            ->assertSet('qrEntryId', $entry->id)
            ->assertSeeHtml('<svg');

        $this->assertDatabaseCount('svnr_validations', 1);
    }

    public function test_qr_code_of_invalid_entry_cannot_be_shown(): void
    {
        $this->checkSvnr('1238010180', '01.01.1980');

        Livewire::test(SvnrChecker::class)
            ->call('showQr', SvnrValidation::sole()->id)
            ->assertStatus(404)
            ->assertSet('qrEntryId', null);
    }

    public function test_seeder_data_matches_the_rules(): void
    {
        $this->seed(DatabaseSeeder::class);

        $entries = SvnrValidation::all();
        $this->assertCount(6, $entries);
        $this->assertTrue($entries->contains(fn ($entry) => substr($entry->svnr, 6, 2) === '13' && $entry->is_valid));

        foreach ($entries as $entry) {
            $passes = Validator::make(['svnr' => $entry->svnr], ['svnr' => new Svnr($entry->birthdate)])->passes();
            $this->assertSame($entry->is_valid, $passes, "Seeder-Eintrag {$entry->svnr} ist falsch markiert");
            $this->assertSame($entry->is_valid, $entry->qr_data !== null);
        }
    }

    private function checkSvnr(string $svnr, string $birthdate): void
    {
        Livewire::test(SvnrChecker::class)
            ->set('svnr', $svnr)
            ->set('birthdate', $birthdate)
            ->call('check');
    }
}

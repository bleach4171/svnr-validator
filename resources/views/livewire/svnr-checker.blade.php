@use('SimpleSoftwareIO\QrCode\Facades\QrCode')

<div class="mx-auto max-w-5xl space-y-8 px-4 py-8">
    <header>
        <h1 class="text-2xl font-bold">SVNR-Checker</h1>
        <p class="text-gray-600">Prüft eine österreichische Sozialversicherungsnummer zusammen mit dem Geburtsdatum.</p>
    </header>

    <div class="grid gap-6 md:grid-cols-2">
        <form wire:submit="check" class="space-y-4 rounded-lg bg-white p-6 shadow">
            <h2 class="text-lg font-semibold">Eingabe</h2>

            <div>
                <label for="svnr" class="block text-sm font-medium">Sozialversicherungsnummer</label>
                <input id="svnr" type="text" inputmode="numeric" maxlength="10" placeholder="z.B. 1237010180"
                       wire:model.live.debounce.300ms="svnr"
                       class="mt-1 w-full rounded border px-3 py-2 @error('svnr') border-red-500 @else border-gray-300 @enderror">
                @error('svnr')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="birthdate" class="block text-sm font-medium">Geburtsdatum</label>
                <input id="birthdate" type="text" maxlength="10" placeholder="TT.MM.JJJJ"
                       wire:model.live.debounce.300ms="birthdate"
                       class="mt-1 w-full rounded border px-3 py-2 @error('birthdate') border-red-500 @else border-gray-300 @enderror">
                @error('birthdate')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            @if ($svnr !== '' && $birthdate !== '' && $errors->isEmpty())
                <p class="text-sm font-medium text-green-700">Die Eingabe ist gültig.</p>
            @endif

            <button type="submit" class="rounded bg-blue-600 px-4 py-2 font-medium text-white hover:bg-blue-700">
                Prüfen und speichern
            </button>
        </form>

        <div class="rounded-lg bg-white p-6 shadow">
            <h2 class="text-lg font-semibold">QR-Code</h2>

            @if ($qrEntry)
                <div class="my-4 flex justify-center">
                    {!! QrCode::size(300)->margin(1)->generate($qrEntry->qr_data) !!}
                </div>
                <dl class="grid grid-cols-2 gap-1 text-sm">
                    <dt class="text-gray-500">SVNR</dt>
                    <dd>{{ $qrEntry->svnr }}</dd>
                    <dt class="text-gray-500">Geburtsdatum</dt>
                    <dd>{{ $qrEntry->birthdate }}</dd>
                    <dt class="text-gray-500">Validiert am</dt>
                    <dd>{{ $qrEntry->created_at->format('d.m.Y H:i:s') }}</dd>
                    <dt class="text-gray-500">Status</dt>
                    <dd class="text-green-700">gültig</dd>
                </dl>
            @else
                <p class="mt-2 text-gray-500">Nach einer gültigen Prüfung wird hier der QR-Code angezeigt.</p>
            @endif
        </div>
    </div>

    <section class="rounded-lg bg-white p-6 shadow">
        <h2 class="mb-4 text-lg font-semibold">Historie</h2>

        @if ($history->isEmpty())
            <p class="text-gray-500">Noch keine Prüfungen gespeichert.</p>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="border-b text-gray-500">
                        <tr>
                            <th class="py-2 pr-4">SVNR</th>
                            <th class="py-2 pr-4">Geburtsdatum</th>
                            <th class="py-2 pr-4">Zeitstempel</th>
                            <th class="py-2 pr-4">Status</th>
                            <th class="py-2">Aktion</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($history as $entry)
                            <tr wire:key="entry-{{ $entry->id }}" class="border-b last:border-0">
                                <td class="py-2 pr-4 font-mono">{{ $entry->svnr }}</td>
                                <td class="py-2 pr-4">{{ $entry->birthdate }}</td>
                                <td class="py-2 pr-4">{{ $entry->created_at->format('d.m.Y H:i:s') }}</td>
                                <td class="py-2 pr-4">
                                    @if ($entry->is_valid)
                                        <span class="rounded bg-green-100 px-2 py-0.5 text-green-800">gültig</span>
                                    @else
                                        <span class="rounded bg-red-100 px-2 py-0.5 text-red-800">ungültig</span>
                                    @endif
                                </td>
                                <td class="py-2">
                                    @if ($entry->is_valid)
                                        <button type="button" wire:click="showQr({{ $entry->id }})"
                                                class="rounded bg-gray-800 px-3 py-1 text-white hover:bg-gray-700">
                                            QR-Code anzeigen
                                        </button>
                                    @else
                                        <button type="button" disabled title="Nur für gültige Einträge"
                                                class="cursor-not-allowed rounded bg-gray-200 px-3 py-1 text-gray-400">
                                            QR-Code anzeigen
                                        </button>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="mt-4">
                {{ $history->links() }}
            </div>
        @endif
    </section>
</div>

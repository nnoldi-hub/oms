<x-filament-panels::page>
    <x-filament::section>
        <x-slot name="heading">Raport executiv</x-slot>
        <x-slot name="description">Situație financiară pe săptămână, pentru decizie rapidă. Cifrele sunt calculate doar din zilele cu cost real introdus.</x-slot>

        <div class="flex flex-wrap items-end gap-3">
            <div class="min-w-[280px]">
                <x-filament::input.wrapper>
                    <x-filament::input.select wire:model.live="weekId">
                        @foreach($this->weekOptions as $id => $label)
                            <option value="{{ $id }}">{{ $label }}</option>
                        @endforeach
                    </x-filament::input.select>
                </x-filament::input.wrapper>
            </div>

            @if($this->report)
                <a href="{{ $this->pdfUrl() }}" target="_blank" rel="noopener" style="display:inline-flex; align-items:center; gap:8px; padding:8px 14px; border-radius:8px; background:#0d6efd; color:#fff; font-weight:600; text-decoration:none;">
                    <x-filament::icon icon="heroicon-o-document-arrow-down" class="h-5 w-5" />
                    Descarcă PDF
                </a>
                <a href="{{ $this->printUrl() }}" target="_blank" rel="noopener" style="display:inline-flex; align-items:center; gap:8px; padding:8px 14px; border-radius:8px; background:#f3f4f6; color:#374151; font-weight:600; text-decoration:none; border:1px solid #d1d5db;">
                    <x-filament::icon icon="heroicon-o-printer" class="h-5 w-5" />
                    Versiune print
                </a>
            @endif
        </div>
    </x-filament::section>

    @if($this->report)
        <x-filament::section>
            @include('weekly-analysis-report-content', ['report' => $this->report])
        </x-filament::section>
    @else
        <x-filament::section>
            <p class="text-sm text-gray-500">Nu există săptămâni pentru raport.</p>
        </x-filament::section>
    @endif
</x-filament-panels::page>

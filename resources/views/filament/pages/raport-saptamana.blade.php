<x-filament-panels::page>
    <div style="display:grid;gap:16px;">
        <section style="background:#fff;border:1px solid #d8e0dc;border-radius:8px;padding:14px;display:flex;flex-wrap:wrap;gap:12px;align-items:end;justify-content:space-between;">
            <label style="display:grid;gap:4px;color:#66756e;font-size:12px;font-weight:700;text-transform:uppercase;">
                Săptămâna
                <select wire:model.live="weekFilter" style="border:1px solid #b9c8bf;border-radius:6px;min-height:42px;padding:8px 10px;background:#fff;">
                    @foreach ($this->weekOptions as $value => $label)
                        <option value="{{ $value }}">{{ $label }}</option>
                    @endforeach
                </select>
            </label>
            <div style="display:flex;flex-wrap:wrap;gap:8px;">
                @if ($this->pdfUrl())
                    <a href="{{ $this->pdfUrl() }}" style="background:#047857;border-radius:6px;color:#fff;font-size:12px;font-weight:700;min-height:38px;padding:9px 14px;text-decoration:none;">Export PDF</a>
                    <a href="{{ $this->printUrl() }}" target="_blank" rel="noopener" style="background:#fff;border:1px solid #b9c8bf;border-radius:6px;color:#334155;font-size:12px;font-weight:700;min-height:38px;padding:9px 14px;text-decoration:none;">Pagina tipăribilă</a>
                @endif
            </div>
        </section>

        @if ($this->selectedWeek === null)
            <div style="background:#fff;border:1px dashed #aebcb5;border-radius:8px;color:#66756e;padding:32px;text-align:center;">
                Nu există săptămâni înregistrate.
            </div>
        @else
            @include('weekly-analysis-report-content', ['report' => $this->report])
        @endif
    </div>

    @push('scripts')
        <script>
            window.addEventListener('beforeprint', () => document.querySelector('.oms-analysis')?.classList.add('is-printing'));
            window.addEventListener('afterprint', () => document.querySelector('.oms-analysis')?.classList.remove('is-printing'));
        </script>
    @endpush
</x-filament-panels::page>

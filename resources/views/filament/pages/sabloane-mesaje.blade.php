<x-filament-panels::page>
    <div style="display:grid;gap:14px;">
        <p style="color:#66756e;font-size:13px;">Aici editezi textele implicite ale mesajelor. Modificările se aplică mesajelor generate de acum înainte; mesajele deja salvate pe grupuri sau pe săptămâni nu se schimbă.</p>

        @foreach ($this->definitions as $key => $definition)
            <section style="background:#fff;border:1px solid #d8e0dc;border-radius:8px;padding:14px;display:grid;gap:8px;">
                <h3 style="font-weight:700;">{{ $definition['label'] }}</h3>
                <p style="color:#66756e;font-size:12px;">{{ $definition['help'] }}</p>
                @if ($definition['placeholders'] !== [])
                    <p style="color:#66756e;font-size:12px;">
                        Marcaje care se completează automat:
                        @foreach ($definition['placeholders'] as $tag => $meaning)
                            <code>{{ $tag }}</code> ({{ $meaning }})@if (! $loop->last), @endif
                        @endforeach
                    </p>
                @endif
                <textarea wire:model="bodies.{{ $key }}" rows="12" style="border:1px solid #b9c8bf;border-radius:6px;padding:10px;width:100%;"></textarea>
                <div style="display:flex;gap:8px;flex-wrap:wrap;">
                    <button type="button" wire:click="saveTemplate('{{ $key }}')" style="background:#047857;border:0;border-radius:6px;color:#fff;cursor:pointer;font-size:12px;font-weight:700;min-height:38px;padding:6px 14px;">Salvează</button>
                    <button type="button" wire:click="resetTemplate('{{ $key }}')" wire:confirm="Revii la textul implicit din aplicație?" style="background:#fff;border:1px solid #b9c8bf;border-radius:6px;cursor:pointer;font-size:12px;font-weight:700;min-height:38px;padding:6px 14px;">Revino la textul implicit</button>
                </div>
            </section>
        @endforeach
    </div>
</x-filament-panels::page>

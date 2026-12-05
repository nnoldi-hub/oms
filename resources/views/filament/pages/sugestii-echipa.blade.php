<x-filament-panels::page>
    @php
        $labels = ['pending' => 'în așteptare', 'accepted' => 'acceptată', 'rejected' => 'respinsă'];
    @endphp

    <div style="display:grid;gap:12px;">
        <p style="color:#66756e;font-size:13px;">Acceptarea marchează doar sugestia. Dacă vrei să schimbi meniul, o faci în Calendar.</p>

        @forelse ($this->suggestions as $suggestion)
            <section style="background:#fff;border:1px solid #d8e0dc;border-radius:8px;padding:14px;display:grid;gap:6px;">
                <div style="display:flex;justify-content:space-between;gap:8px;flex-wrap:wrap;font-size:13px;">
                    <strong>{{ $suggestion->dailyMeal?->meal_date?->translatedFormat('l, d.m.Y') ?? '—' }} · {{ $suggestion->dailyMeal?->menu?->name ?? 'fără meniu' }}</strong>
                    <span style="color:#66756e;">{{ $suggestion->user?->name ?? '—' }} · {{ $suggestion->created_at->format('d.m.Y H:i') }}</span>
                </div>
                <div>{{ $suggestion->body }}</div>
                <div style="font-size:12px;color:#66756e;">
                    Stare: <strong>{{ $labels[$suggestion->status] ?? $suggestion->status }}</strong>
                    @if ($suggestion->resolver) · de {{ $suggestion->resolver->name }} @endif
                    @if ($suggestion->resolution_note) · {{ $suggestion->resolution_note }} @endif
                </div>

                @if ($suggestion->status === 'pending')
                    @if ($resolvingId === $suggestion->id)
                        <input type="text" wire:model="resolutionNote" maxlength="300" placeholder="Notă pentru cel care a propus (opțional)" style="border:1px solid #b9c8bf;border-radius:6px;padding:8px;">
                        <div style="display:flex;gap:8px;">
                            <button type="button" wire:click="accept({{ $suggestion->id }})" style="background:#047857;border-radius:6px;color:#fff;font-size:12px;font-weight:700;padding:8px 14px;">Acceptă</button>
                            <button type="button" wire:click="reject({{ $suggestion->id }})" style="background:#9f1239;border-radius:6px;color:#fff;font-size:12px;font-weight:700;padding:8px 14px;">Respinge</button>
                            <button type="button" wire:click="$set('resolvingId', null)" style="border:1px solid #b9c8bf;border-radius:6px;font-size:12px;padding:8px 14px;">Anulează</button>
                        </div>
                    @else
                        <div>
                            <button type="button" wire:click="$set('resolvingId', {{ $suggestion->id }})" style="border:1px solid #b9c8bf;border-radius:6px;font-size:12px;font-weight:700;padding:8px 14px;">Răspunde</button>
                        </div>
                    @endif
                @endif
            </section>
        @empty
            <div style="background:#fff;border:1px dashed #aebcb5;border-radius:8px;color:#66756e;padding:24px;text-align:center;">Nu există sugestii.</div>
        @endforelse
    </div>
</x-filament-panels::page>

<x-filament-panels::page>
    <style>
        .oms-calendar { --ink: #16231e; --muted: #66756e; --line: #d8e0dc; --surface: #fff; --soft: #f4f7f5; --green: #047857; --green-soft: #e7f5ed; --amber: #b45309; --amber-soft: #fff5df; color: var(--ink); max-width: 100%; overflow-x: clip; }
        .oms-calendar * { box-sizing: border-box; }
        .oms-calendar__toolbar { align-items: end; border-bottom: 1px solid var(--line); display: flex; gap: 24px; justify-content: space-between; padding-bottom: 20px; }
        .oms-calendar__eyebrow { color: var(--green); font-size: 13px; font-weight: 700; margin: 0 0 6px; text-transform: uppercase; }
        .oms-calendar__title { font-size: 30px; font-weight: 750; line-height: 1.1; margin: 0; }
        .oms-calendar__selector { display: grid; gap: 6px; min-width: 310px; }
        .oms-calendar__selector label, .oms-card__label { color: var(--muted); font-size: 12px; font-weight: 700; text-transform: uppercase; }
        .oms-calendar select, .oms-card__input, .oms-card__select { background: var(--surface); border: 1px solid #b9c8bf; border-radius: 6px; color: var(--ink); font: inherit; font-size: 16px; min-height: 44px; padding: 8px 11px; width: 100%; }
        .oms-card__select { min-height: 44px; font-size: 16px; }
        .oms-calendar__weekdays { align-items: center; display: flex; flex-wrap: wrap; gap: 10px; margin: 18px 0 4px; }
        .oms-calendar__weekdays-label { color: var(--muted); font-size: 12px; font-weight: 700; text-transform: uppercase; }
        .oms-calendar__weekday { align-items: center; background: var(--soft); border: 1px solid var(--line); border-radius: 999px; cursor: pointer; display: inline-flex; font-size: 13px; font-weight: 650; gap: 7px; padding: 7px 13px; }
        .oms-calendar__weekday input { accent-color: var(--green); height: 16px; width: 16px; }
        .oms-calendar__weekday.is-on { background: var(--green-soft); border-color: #91b4a2; color: var(--green); }
        .oms-calendar__summary { align-items: center; display: flex; flex-wrap: wrap; gap: 16px; justify-content: space-between; margin: 22px 0; }
        .oms-calendar__dates { color: var(--muted); font-size: 15px; margin: 0; }
        .oms-calendar__report { background: var(--green); border-radius: 6px; color: #fff; font-size: 14px; font-weight: 700; display: inline-flex; align-items: center; justify-content: center; min-height: 44px; padding: 11px 15px; text-decoration: none; }
        .oms-calendar__reports { align-items: center; display: flex; flex-wrap: wrap; gap: 8px; }
        .oms-calendar__report--secondary { background: #fff; border: 1px solid #91b4a2; color: #166534; cursor: pointer; }
        .oms-calendar__grid { display: grid; gap: 20px; grid-template-columns: repeat(3, minmax(0, 1fr)); }
        .oms-card { background: var(--surface); border: 1px solid var(--line); border-radius: 8px; box-shadow: 0 2px 6px rgb(22 35 30 / 8%); display: flex; flex-direction: column; min-height: 350px; min-width: 0; overflow: hidden; }
        .oms-card__header { align-items: center; background: var(--soft); border-bottom: 1px solid var(--line); display: flex; justify-content: space-between; padding: 15px 16px; }
        .oms-card__day { font-size: 18px; font-weight: 750; margin: 0; text-transform: capitalize; }
        .oms-card__date { color: var(--muted); font-size: 13px; margin: 3px 0 0; }
        .oms-card__ordinal { background: var(--green-soft); border-radius: 5px; color: var(--green); font-size: 12px; font-weight: 700; padding: 6px 8px; }
        .oms-card__supply-indicators { align-items: center; display: flex; flex-wrap: wrap; gap: 6px; margin-top: 10px; }
        .oms-card__supply-indicator { align-items: center; background: var(--surface); border: 1px solid var(--line); border-radius: 999px; cursor: help; display: inline-flex; font-size: 17px; height: 30px; justify-content: center; width: 30px; }
        .oms-card__content { display: grid; gap: 15px; padding: 17px; }
        .oms-card__value { font-size: 15px; font-weight: 650; line-height: 1.45; margin: 4px 0 0; }
        .oms-card__meal { border: 1px solid #b8dbc6; border-radius: 6px; padding: 12px; }
        .oms-card__meal--main { background: var(--green-soft); }
        .oms-card__meal--soup { background: var(--amber-soft); border-color: #f0d29e; }
        .oms-card__meal--dessert { background: #eef2ff; border-color: #bfc9ef; }
        .oms-card__meal--main .oms-card__label { color: var(--green); }
        .oms-card__meal--soup .oms-card__label { color: var(--amber); }
        .oms-card__meal--dessert .oms-card__label { color: #4338ca; }
        .oms-card__meal-row { align-items: center; display: flex; flex-wrap: wrap; gap: 8px; margin-top: 7px; }
        .oms-card__meal-row .oms-card__select { flex: 1 1 160px; min-width: 0; }
        .oms-card__mini { background: #fff; border: 1px solid #91b4a2; border-radius: 6px; color: #166534; cursor: pointer; font-size: 18px; font-weight: 800; line-height: 1; min-height: 44px; min-width: 44px; padding: 0 11px; }
        .oms-card__mini--save { background: var(--green); border-color: var(--green); color: #fff; }
        .oms-card__mini--new { font-size: 14px; padding: 0 10px; }
        .oms-card__warnings { background: var(--amber-soft); border: 1px solid #f0d29e; border-radius: 6px; color: var(--amber); font-size: 13px; line-height: 1.5; margin: 0; padding: 10px 12px; }
        .oms-card__warnings ul { margin: 0; padding-left: 18px; }
        .oms-card__usage-note { background: var(--amber-soft); border: 1px solid #f0d29e; border-radius: 6px; color: var(--amber); font-size: 13px; line-height: 1.5; margin: 0; padding: 10px 12px; }
        .oms-card__usage-note ul { margin: 0; padding-left: 18px; }
        .oms-card__footer { background: var(--soft); border-top: 1px solid var(--line); margin-top: auto; padding: 16px; }
        .oms-card__edit { align-items: center; display: flex; gap: 8px; margin-top: 7px; }
        .oms-card__input { font-size: 20px; font-weight: 750; text-align: center; }
        .oms-card__save { align-items: center; background: var(--green); border: 0; border-radius: 6px; color: #fff; cursor: pointer; display: inline-flex; font-size: 22px; font-weight: 800; min-height: 44px; justify-content: center; line-height: 1; width: 46px; }
        .oms-card__save:disabled { cursor: wait; opacity: .65; }
        .oms-card__count { color: var(--green); font-size: 32px; font-weight: 750; margin: 5px 0 0; }
        .oms-card__error { color: #be123c; font-size: 13px; margin: 7px 0 0; }
        .oms-card__print { align-items: center; color: var(--green); display: inline-flex; font-size: 13px; font-weight: 700; margin-top: 12px; min-height: 44px; text-decoration: underline; }
        .oms-card__actions { display: flex; flex-wrap: wrap; gap: 8px; margin-top: 12px; }
        .oms-card__action { align-items: center; background: #fff; border: 1px solid #91b4a2; border-radius: 5px; color: #166534; cursor: pointer; display: inline-flex; font: inherit; font-size: 13px; font-weight: 700; justify-content: center; min-height: 44px; padding: 7px 11px; text-decoration: none; }
        .oms-card__action:hover { background: var(--green-soft); }
        .oms-card__cooked { align-items: center; background: #fff; border: 1px solid var(--line); border-radius: 6px; display: flex; flex-wrap: wrap; gap: 10px; margin-top: 12px; padding: 11px 12px; }
        .oms-card__cooked-label { align-items: center; display: flex; font-size: 14px; font-weight: 700; gap: 8px; min-height: 44px; }
        .oms-card__cooked-label input { accent-color: var(--green); height: 18px; width: 18px; }
        .oms-card__cooked-cost { display: flex; flex-wrap: wrap; gap: 8px; min-width: 180px; }
        .oms-card__cooked-cost .oms-card__select { flex: 1 1 160px; min-height: 44px; min-width: 0; }
        .oms-card__cooked-cost input { flex: 1 1 120px; min-height: 44px; min-width: 0; text-align: right; }
        .oms-modal { background: rgb(22 35 30 / 55%); display: flex; inset: 0; justify-content: center; overflow-y: auto; padding: 24px 16px; position: fixed; z-index: 60; }
        .oms-modal__panel { background: var(--surface); border-radius: 10px; box-shadow: 0 18px 45px rgb(22 35 30 / 35%); display: flex; flex-direction: column; gap: 14px; max-height: calc(100dvh - 48px); max-width: 460px; overflow-y: auto; padding: 22px; width: 100%; -webkit-overflow-scrolling: touch; }
        .oms-modal__title { font-size: 19px; font-weight: 750; margin: 0; }
        .oms-modal__label { color: var(--muted); font-size: 12px; font-weight: 700; text-transform: uppercase; }
        .oms-modal__hint { color: var(--muted); font-size: 13px; line-height: 1.5; margin: 0; }
        .oms-modal__row { display: grid; gap: 6px; }
        .oms-modal__radio { align-items: center; display: flex; gap: 8px; font-size: 14px; }
        .oms-modal__buttons { display: flex; flex-wrap: wrap; gap: 10px; justify-content: flex-end; margin-top: 4px; }
        .oms-modal__confirm { align-items: center; background: var(--green); border: 0; border-radius: 6px; color: #fff; cursor: pointer; display: inline-flex; font: inherit; font-weight: 700; justify-content: center; min-height: 44px; padding: 9px 15px; }
        .oms-modal__confirm--link { display: inline-flex; text-decoration: none; }
        .oms-modal__cancel { align-items: center; background: #fff; border: 1px solid var(--line); border-radius: 6px; color: var(--ink); cursor: pointer; display: inline-flex; font: inherit; font-weight: 700; justify-content: center; min-height: 44px; padding: 9px 15px; }
        .oms-modal__danger { align-items: center; background: #be123c; border: 0; border-radius: 6px; color: #fff; cursor: pointer; display: inline-flex; font: inherit; font-weight: 700; justify-content: center; min-height: 44px; padding: 9px 15px; }
        .oms-card__budget { border-top: 1px solid var(--line); display: grid; gap: 9px; margin-top: 14px; padding-top: 14px; }
        .oms-card__budget-grid { display: grid; gap: 8px; grid-template-columns: 1fr 1fr auto; }
        .oms-card__budget-input { background: var(--surface); border: 1px solid #b9c8bf; border-radius: 5px; color: var(--ink); font-size: 16px; min-height: 44px; min-width: 0; padding: 8px; width: 100%; }
        .oms-card__budget-save { align-items: center; background: #b45309; border: 0; border-radius: 5px; color: #fff; cursor: pointer; display: inline-flex; font-size: 18px; font-weight: 800; justify-content: center; min-height: 44px; min-width: 44px; padding: 0 11px; }
        .oms-card__budget-result { font-size: 12px; line-height: 1.45; margin: 0; }
        .oms-card__budget-result strong { color: var(--green); }
        .oms-card__value { overflow-wrap: anywhere; }
        .oms-calendar__empty { border: 1px dashed #aebcb5; border-radius: 8px; color: var(--muted); padding: 32px; text-align: center; }
        .dark .oms-calendar { --ink: #ecf5ef; --muted: #b4c1ba; --line: #3d4d45; --surface: #1e2823; --soft: #26322c; --green-soft: #123c2b; --amber-soft: #3d2c10; }
        .dark .oms-card__meal--dessert { background: #27264d; border-color: #5653a4; }
        .dark .oms-card__meal--dessert .oms-card__label { color: #c7d2fe; }
        .dark .oms-card__cooked, .dark .oms-card__mini { background: #26322c; }
        @media (max-width: 1023.98px) { .oms-calendar__grid { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
        @media (max-width: 700px) { .oms-calendar__toolbar { align-items: stretch; flex-direction: column; } .oms-calendar__selector { min-width: 0; } .oms-calendar__title { font-size: 26px; } }
        @media (max-width: 639.98px) {
            .oms-calendar__grid { grid-template-columns: 1fr; }
            .oms-calendar input, .oms-calendar select, .oms-calendar textarea { font-size: 16px !important; }
            .oms-modal { padding: 12px; }
            .oms-modal__panel { padding: 16px; max-height: calc(100dvh - 24px); }
            .oms-card__budget-grid { gap: 6px; grid-template-columns: minmax(0, 1fr) minmax(0, 1fr) auto; }
        }
    </style>

    <div class="oms-calendar">
        <div class="oms-calendar__toolbar">
            <div>
                <p class="oms-calendar__eyebrow">Planificare mese</p>
                <h1 class="oms-calendar__title">Calendar saptamanal</h1>
            </div>
            <div class="oms-calendar__selector">
                <label for="calendar-week">Alege saptamana</label>
                <select id="calendar-week" wire:model.live="weekId">
                    @foreach ($this->visibleWeeks as $week)
                        <option value="{{ $week->id }}">Saptamana {{ $week->week_number }}: {{ $week->start_date->format('d.m') }} - {{ $week->start_date->addDays(4)->format('d.m.Y') }}</option>
                    @endforeach
                </select>
                <label style="display:flex;align-items:center;gap:6px;font-size:12px;margin-top:6px;">
                    <input type="checkbox" wire:model.live="showPastWeeks"> Arată și săptămânile trecute
                </label>
                @if (auth()->user()?->isAdmin())
                    <button class="oms-calendar__report oms-calendar__report--secondary" type="button" wire:click="openCreateWeek" style="margin-top:6px;">Saptamana noua</button>
                @endif
            </div>
        </div>

        @if ($this->canViewScheduleSummary)
            @include('filament.partials.weekly-schedule-summary', [
                'weeks' => $this->scheduleSummary,
                'selectedWeekId' => $this->weekId,
                'hint' => 'Săptămâna în curs și următoarea · zilele se calculează din program',
            ])
        @endif

        @if ($this->pendingSuggestionsCount > 0)
            <a href="{{ \App\Filament\Pages\SugestiiEchipa::getUrl(panel: 'admin') }}" style="display:block;background:#fef2f2;border:1px solid #fca5a5;border-radius:6px;color:#991b1b;font-size:13px;font-weight:700;margin:8px 0;padding:8px 12px;text-decoration:none;">
                {{ $this->pendingSuggestionsCount }} {{ $this->pendingSuggestionsCount === 1 ? 'sugestie de la echipă așteaptă' : 'sugestii de la echipă așteaptă' }} răspuns. Vezi și răspunde →
            </a>
        @endif

        @if ($this->selectedWeek)
            <div class="oms-calendar__weekdays">
                <span class="oms-calendar__weekdays-label">Zile lucratoare</span>
                @foreach ($this->workingDayDates as $date => $isWorking)
                    <label class="oms-calendar__weekday {{ $isWorking ? 'is-on' : '' }}" wire:key="working-day-{{ $date }}-{{ $isWorking ? 1 : 0 }}">
                        <input
                            type="checkbox"
                            @checked($isWorking)
                            @if (auth()->user()?->isAdmin())
                                wire:click="toggleWorkingDay('{{ $date }}')"
                            @else
                                disabled
                            @endif
                        >
                        {{ \Carbon\CarbonImmutable::parse($date)->translatedFormat('D d.m') }}
                    </label>
                @endforeach
            </div>

            <div class="oms-calendar__summary">
                <p class="oms-calendar__dates">{{ $this->selectedWeek->start_date->translatedFormat('j F Y') }} - {{ $this->selectedWeek->start_date->addDays(4)->translatedFormat('j F Y') }}</p>
                <div class="oms-calendar__reports">
                    @if (auth()->user()?->isAdmin())
                        <button class="oms-calendar__report oms-calendar__report--secondary" type="button" wire:click="openSuggestWeek({{ $this->selectedWeek->id }})">Sugereaza meniul</button>
                        <button class="oms-calendar__report oms-calendar__report--secondary" type="button" wire:click="openProgramPeriod({{ $this->selectedWeek->id }})">Programeaza perioada</button>
                        <button class="oms-calendar__report oms-calendar__report--secondary" type="button" wire:click="openMoveWeek({{ $this->selectedWeek->id }})">Mută săptămâna</button>
                        <button class="oms-calendar__report oms-calendar__report--secondary" type="button" wire:click="openWeekChange('move')">Schimbă congregația</button>
                        <button class="oms-calendar__report oms-calendar__report--secondary" type="button" wire:click="openWeekChange('swap')">Interschimbă săptămâni</button>
                        <button class="oms-calendar__report oms-calendar__report--secondary" type="button" wire:click="openDeleteWeek({{ $this->selectedWeek->id }})">Șterge săptămâna</button>
                        <a class="oms-calendar__report oms-calendar__report--secondary" href="{{ route('filament.admin.pages.plan-sprijin', ['week' => $this->selectedWeek->id]) }}">Plan sprijin</a>
                        <button class="oms-calendar__report oms-calendar__report--secondary" type="button" wire:click="clearWeekMenus" wire:confirm="Golești rețetele din toate zilele acestei săptămâni? Zilele deja marcate ca gătite rămân neschimbate.">Golește rețetele săptămânii</button>
                        @if ($this->missingRecipeDays > 0)
                            <button class="oms-calendar__report oms-calendar__report--secondary" type="button" wire:click="remindResponsible">Anunță responsabilul</button>
                        @endif
                    @elseif (auth()->user()?->isCoordinator() && $this->canSeeWeekFinancials($this->selectedWeek))
                        <button class="oms-calendar__report oms-calendar__report--secondary" type="button" wire:click="openWeekChangeRequest">Cere schimbarea săptămânii</button>
                    @endif
                    @if ($this->canSeeWeekFinancials($this->selectedWeek))
                        <a class="oms-calendar__report" href="{{ route('weekly-reports.show', $this->selectedWeek) }}" target="_blank">Raport saptamanal</a>
                    @endif
                    @if ($this->canSeeWeekPeople($this->selectedWeek))
                        <button
                            class="oms-calendar__report oms-calendar__report--secondary"
                            type="button"
                            x-data
                            x-on:click="navigator.clipboard.writeText(@js($this->whatsappMessages['week'] ?? '')); $wire.call('notifyMessageCopied')"
                        >Copiaza planul saptamanii</button>
                        <button
                            class="oms-calendar__report oms-calendar__report--secondary"
                            type="button"
                            x-data
                            x-on:click="navigator.clipboard.writeText(@js($this->simpleWeekReport)); $wire.call('notifyMessageCopied')"
                        >Copiază raportul simplu</button>
                        <a
                            class="oms-calendar__report oms-calendar__report--secondary"
                            href="https://wa.me/?text={{ rawurlencode($this->simpleWeekReport) }}"
                            target="_blank"
                            rel="noopener"
                        >WhatsApp raport simplu</a>
                    @endif
                    @if ($this->canDownloadPlanPdf)
                        <button class="oms-calendar__report oms-calendar__report--secondary" type="button" wire:click="openPlanPdf">Descarcă PDF planul săptămânii</button>
                    @endif
                    @if ($this->selectedWeek->congregation && $this->canSeeCongregationSheet($this->selectedWeek->congregation))
                        <a class="oms-calendar__report oms-calendar__report--secondary" href="{{ route('congregation-weekly-reports.show', [$this->selectedWeek, $this->selectedWeek->congregation]) }}" target="_blank">Fisa congregatiei care gateste</a>
                    @endif
                </div>
            </div>

            @if ($this->missingRecipeDays > 0)
                <p style="background:#fef3c7;border:1px solid #f59e0b;border-radius:6px;color:#78350f;font-size:13px;margin:8px 0;padding:8px 12px;">
                    {{ $this->missingRecipeDays }} {{ $this->missingRecipeDays === 1 ? 'zi nu are' : 'zile nu au' }} rețete alese în această săptămână. Alege felurile la care v-ați gândit să gătiți.
                </p>
            @endif

            <div class="oms-calendar__grid">
                @foreach ($this->selectedWeek->dailyMeals as $dailyMeal)
                    @php($dailyCost = $this->dailyCosts[$dailyMeal->id])
                    @php($costPerPortion = $dailyMeal->estimated_people > 0 ? $dailyCost['total_cost'] / $dailyMeal->estimated_people : null)
                    @php($maximumPortions = $dailyMeal->maximum_budget !== null && $costPerPortion !== null && $costPerPortion > 0 ? (int) floor((float) $dailyMeal->maximum_budget / $costPerPortion) : null)
                    @php($budgetDifference = $dailyMeal->maximum_budget === null ? null : (float) $dailyMeal->maximum_budget - $dailyCost['total_cost'])
                    @php($contribution = $dailyMeal->contributor_count ? $dailyCost['total_cost'] / $dailyMeal->contributor_count : null)
                    @php($warnings = $this->cardWarnings[$dailyMeal->id] ?? [])
                    <article class="oms-card" wire:key="calendar-meal-{{ $dailyMeal->id }}">
                        <header class="oms-card__header">
                            <div>
                                <p class="oms-card__day">{{ $dailyMeal->meal_date->translatedFormat('l') }}</p>
                                <p class="oms-card__date">{{ $dailyMeal->meal_date->format('d.m.Y') }}</p>
                            </div>
                            <span class="oms-card__ordinal">Ziua {{ $this->workingDayPosition($dailyMeal->id) }}</span>
                        </header>
                        @if (!empty($this->supplyIndicators[$dailyMeal->meal_date->toDateString()] ?? []))
                            <div class="oms-card__supply-indicators" aria-label="Resurse de aprovizionare">
                                @foreach ($this->supplyIndicators[$dailyMeal->meal_date->toDateString()] as $indicator)
                                    <span class="oms-card__supply-indicator" title="{{ $indicator['label'] }}" aria-label="{{ $indicator['label'] }}">{{ $indicator['icon'] }}</span>
                                @endforeach
                            </div>
                        @endif
                        <div class="oms-card__content">
                            <div>
                                <p class="oms-card__label">Gateste</p>
                                <p class="oms-card__value">{{ $dailyMeal->cookingCongregation?->name ?? 'Nealocata' }}</p>
                                <p class="oms-card__label">Contribuie</p>
                                <p class="oms-card__value">{{ $dailyMeal->contributingCongregations->pluck('name')->implode(', ') ?: 'Nealocata' }}</p>
                                @if (auth()->user()?->isAdmin())
                                    <select class="oms-card__select" multiple size="3" aria-label="Congregatiile contribuitoare" wire:model="dayCongregations.{{ $dailyMeal->id }}">
                                        @foreach ($this->contributorOptions as $congregation)
                                            @if ((int) $congregation->id !== (int) $dailyMeal->congregation_id)
                                                <option value="{{ $congregation->id }}">{{ $congregation->name }}</option>
                                            @endif
                                        @endforeach
                                    </select>
                                    <button class="oms-card__mini oms-card__mini--save" type="button" title="Salveaza congregatiile contribuitoare" wire:click="saveDayCongregations({{ $dailyMeal->id }})">✓</button>
                                @endif
                            </div>

                            @php($canPlan = $this->canOrganize($dailyMeal))
                            @if ($canPlan && auth()->user()?->isCoordinator())
                                <button class="oms-card__mini" type="button" wire:click="openDayChange({{ $dailyMeal->id }}, 'replace')">Schimba congregatia</button>
                                <button class="oms-card__mini" type="button" wire:click="openDayChange({{ $dailyMeal->id }}, 'swap')">Interschimba cu alta zi</button>
                            @elseif ($this->canChangeContribution($dailyMeal) && ! auth()->user()?->isAdmin())
                                <button class="oms-card__mini" type="button" wire:click="openDayChange({{ $dailyMeal->id }}, 'replace')">Schimba contributia mea</button>
                            @endif
                                                        @php($mealSections = [
                                ['main', 'Fel principal', 'plannedMenus', $this->menuOptions['main']],
                                ['soup', 'Ciorba', 'plannedSoups', $this->menuOptions['soup']],
                                ['dessert', 'Desert / gustare', 'plannedDesserts', $this->menuOptions['dessert']],
                            ])
                            @foreach ($mealSections as [$type, $label, $property, $options])
                                @php($selectedId = $this->{$property}[$dailyMeal->id] ?? null)
                                @php($selectedOption = $selectedId ? $options->firstWhere('id', (int) $selectedId) : null)
                                @php($selectedStats = $selectedOption?->planning_stats ?? null)
                                <div class="oms-card__meal oms-card__meal--{{ $type }}">
                                    <p class="oms-card__label">{{ $label }}</p>
                                    @if ($canPlan)
                                        <div class="oms-card__meal-row">
                                            <select class="oms-card__select" wire:model.live="{{ $property }}.{{ $dailyMeal->id }}">
                                                <option value="">- neales -</option>
                                                @foreach ($options as $option)
                                                    @php($color = $option->usage_color ?? 'green')
                                                    @php($status = $color === 'red' ? '[RECENT]' : ($color === 'yellow' ? '[ATENTIE]' : '[OK]'))
                                                    <option value="{{ $option->id }}">{{ $option->name }} - {{ $option->planning_stats['label'] ?? $option->usage_label }} {{ $status }}{{ $option->is_reviewed ? '' : ' [noua, de verificat]' }}</option>
                                                @endforeach
                                            </select>
                                            <button class="oms-card__mini oms-card__mini--save" type="button" title="Salveaza" wire:click="savePlannedMenu({{ $dailyMeal->id }}, '{{ $type }}')">OK</button>
                                            <button class="oms-card__mini oms-card__mini--new" type="button" title="Fel nou" wire:click="openNewDish({{ $dailyMeal->id }}, '{{ $type }}')">+ nou</button>
                                        </div>
                                        @if ($selectedStats)
                                            @php($status = ($selectedStats['color'] ?? 'green') === 'red' ? '[RECENT]' : (($selectedStats['color'] ?? 'green') === 'yellow' ? '[ATENTIE]' : '[OK]'))
                                            <p class="oms-card__meta" style="margin-top:4px;font-size:12px;line-height:1.35;color:#475569;">
                                                {{ $status }} {{ $selectedStats['label'] ?? '' }}
                                                @if (($selectedStats['usage_count'] ?? 0) > 0)
                                                    | {{ $selectedStats['usage_count'] }} aparitii
                                                @endif
                                                @if (($selectedStats['future_count'] ?? 0) > 0)
                                                    | planificata in viitor: {{ $selectedStats['future_count'] }}
                                                @endif
                                            </p>
                                        @endif
                                        @foreach (($this->menuSelectionWarnings[$dailyMeal->id] ?? []) as $warn)
                                            @if (($warn['type'] ?? null) === $type)
                                                <p class="oms-card__meta" style="margin-top:4px;font-size:12px;line-height:1.35;{{ ($warn['tone'] ?? '') === 'red' ? 'color:#b91c1c;font-weight:600;' : 'color:#b45309;' }}">{{ $warn['message'] }}</p>
                                            @endif
                                        @endforeach
                                    @else
                                        @php($selectedMenu = $dailyMeal->{['main' => 'menu', 'soup' => 'soupMenu', 'dessert' => 'dessertMenu'][$type]})
                                        <p class="oms-card__value">{{ $selectedMenu?->name ?? '-' }}@if ($selectedMenu && ! $selectedMenu->is_reviewed)  noua, de verificat @endif</p>
                                    @endif
                                </div>
                            @endforeach

                            @if (($usageNotes = $this->menuUsageNotes[$dailyMeal->id] ?? []) !== [])
                                <div class="oms-card__usage-note" aria-label="Istoricul folosirii meniurilor selectate">
                                    <ul>
                                        @foreach ($usageNotes as $type => $note)
                                            <li>{{ ['main' => 'Fel principal', 'soup' => 'Ciorba', 'dessert' => 'Desert'][$type] ?? $type }}: {{ $note }}</li>
                                        @endforeach
                                    </ul>
                                </div>
                            @endif

                            @if ($warnings !== [])
                                <div class="oms-card__warnings">
                                    <ul>
                                        @foreach ($warnings as $warning)
                                            <li>{{ $warning }}</li>
                                        @endforeach
                                    </ul>
                                </div>
                            @endif

                            @if (isset($this->upcomingWarnings[$dailyMeal->id]))
                                <div class="oms-card__warnings oms-card__warnings--urgent">
                                    <strong>Atentie in urmatoarele 3 zile:</strong>
                                    roluri neacoperite - {{ $this->upcomingWarnings[$dailyMeal->id] }}.
                                </div>
                            @endif

                            @php($recentHistory = $this->recentMenuHistory[$dailyMeal->id] ?? [])
                            @if ($recentHistory !== [])
                                <details class="oms-card__meta" style="margin-top:8px;">
                                    <summary style="cursor:pointer;font-size:12px;color:#334155;font-weight:600;">Istoric meniu (ultimele 3)</summary>
                                    <div style="margin-top:6px;display:grid;gap:4px;font-size:12px;color:#475569;">
                                        @foreach ($recentHistory as $item)
                                            <div style="padding:6px 8px;border-radius:8px;background:#f8fafc;border:1px solid #e2e8f0;">
                                                <strong>Saptamana {{ $item['week'] ?? '-' }}</strong> | {{ $item['date'] }}
                                                <div>{{ collect([$item['main'] ?? null, $item['soup'] ?? null, $item['dessert'] ?? null])->filter()->implode(' + ') ?: 'Fara meniu salvat' }}</div>
                                            </div>
                                        @endforeach
                                    </div>
                                </details>
                            @endif
                        </div>
                        <footer class="oms-card__footer">
                            <p class="oms-card__label">Portii estimate</p>
                            @if (auth()->user()?->isConstructionTeam() || $this->canOrganize($dailyMeal))
                                <div class="oms-card__edit">
                                    <input class="oms-card__input" type="number" inputmode="numeric" min="0" max="5000" wire:model.live.debounce.300ms="estimatedPeople.{{ $dailyMeal->id }}" aria-label="Portii estimate pentru {{ $dailyMeal->meal_date->format('d.m.Y') }}">
                                    <button class="oms-card__save" type="button" title="Salveaza portiile" aria-label="Salveaza portiile" wire:click="saveEstimatedPeople({{ $dailyMeal->id }})" wire:loading.attr="disabled" wire:target="saveEstimatedPeople({{ $dailyMeal->id }})">OK</button>
                                </div>
                                @error("estimatedPeople.{$dailyMeal->id}")
                                    <p class="oms-card__error">{{ $message }}</p>
                                @enderror
                            @else
                                <p class="oms-card__count">{{ $dailyMeal->estimated_people }}</p>
                            @endif
                            @if ($this->canSeeFinancials($dailyMeal))
                            <div class="oms-card__budget">
                                <p class="oms-card__label">Buget estimat, cost si contributii</p>
                                @if ($this->canOrganize($dailyMeal))
                                    <div class="oms-card__budget-grid">
                                        <input class="oms-card__budget-input" type="number" inputmode="decimal" min="0" step="0.01" wire:model.live.debounce.300ms="maximumBudget.{{ $dailyMeal->id }}" aria-label="Buget estimat maxim in RON" placeholder="Buget estimat (RON)">
                                        <input class="oms-card__budget-input" type="number" inputmode="numeric" min="1" step="1" wire:model.live.debounce.300ms="contributorCount.{{ $dailyMeal->id }}" aria-label="Numar de persoane care contribuie" placeholder="Contributori">
                                        <button class="oms-card__budget-save" type="button" title="Salveaza bugetul estimat" aria-label="Salveaza bugetul estimat" wire:click="saveBudget({{ $dailyMeal->id }})">✓</button>
                                    </div>
                                @endif
                                @if ($dailyMeal->maximum_budget !== null)
                                    <p class="oms-card__budget-result"><strong>Buget estimat:</strong> {{ number_format((float) $dailyMeal->maximum_budget, 2, '.', ' ') }} RON.</p>
                                @endif
                                @if ($dailyCost['is_partial'])
                                    <p class="oms-card__budget-result"><strong>Cost estimat (partial):</strong> {{ number_format($dailyCost['total_cost'], 2, '.', ' ') }} RON pana acum. Completeaza preturile sau introduce costul estimat per portie.</p>
                                @else
                                    <p class="oms-card__budget-result"><strong>Cost estimat:</strong> {{ number_format($dailyCost['total_cost'], 2, '.', ' ') }} RON{{ $costPerPortion === null ? '' : ' (' . number_format($costPerPortion, 2, '.', ' ') . ' RON/portie)' }}.</p>
                                    @if ($maximumPortions !== null)<p class="oms-card__budget-result"><strong>In bugetul estimat:</strong> aproximativ {{ $maximumPortions }} portii. Diferenta: {{ number_format($budgetDifference, 2, '.', ' ') }} RON.</p>@endif
                                    @if ($contribution !== null)<p class="oms-card__budget-result"><strong>Contributie estimata:</strong> {{ number_format($contribution, 2, '.', ' ') }} RON/persoana.</p>@endif
                                @endif
                                @if ($dailyMeal->actual_cost !== null)
                                    <p class="oms-card__budget-result"><strong>Cost real:</strong> {{ number_format((float) $dailyMeal->actual_cost, 2, '.', ' ') }} RON.</p>
                                @endif
                                @php($dayContributions = $this->dailyContributions[$dailyMeal->id] ?? ['paid' => 0.0, 'promised' => 0.0, 'total' => 0.0])
                                @if ($dayContributions['total'] > 0)
                                    <p class="oms-card__budget-result">
                                        <strong>Contributii primite:</strong> {{ number_format($dayContributions['paid'], 2, '.', ' ') }} RON
                                        @if ($dayContributions['promised'] > 0)
                                            · <strong>Contributii promise:</strong> {{ number_format($dayContributions['promised'], 2, '.', ' ') }} RON
                                        @endif
                                    </p>
                                @endif
                            </div>
                            @endif

                            @if ($this->canOrganize($dailyMeal))
                                <div class="oms-card__cooked">
                                    <label class="oms-card__cooked-label">
                                        <input type="checkbox" wire:model="cookedFlags.{{ $dailyMeal->id }}">
                                        S-a gatit
                                    </label>
                                    <div class="oms-card__cooked-cost">
                                        <select class="oms-card__select" wire:model="actualMenus.{{ $dailyMeal->id }}" title="Felul principal gatit de fapt">
                                            <option value="">Fel real = cel planificat</option>
                                            @foreach ($this->actualMenuOptions['main'] as $option)
                                                <option value="{{ $option->id }}">{{ $option->name }}</option>
                                            @endforeach
                                        </select>
                                        <input class="oms-card__input" type="number" inputmode="decimal" min="0" step="0.01" wire:model="actualCosts.{{ $dailyMeal->id }}" placeholder="Cost real" title="Costul real al zilei (RON)" style="font-size:14px;font-weight:600;">
                                        <input class="oms-card__input" type="text" maxlength="120" wire:model="cateringSuppliers.{{ $dailyMeal->id }}" placeholder="Catering: de unde (daca nu s-a gatit)" title="Daca nu a gatit nimeni si s-a comandat, scrie de unde (furnizor)" style="font-size:13px;">
                                        <button class="oms-card__mini oms-card__mini--save" type="button" title="Salveaza gatitul si costul real" wire:click="markCooked({{ $dailyMeal->id }})">✓</button>
                                    </div>
                                </div>
                            @endif

                            @if (auth()->user()?->isAdmin())
                                <div class="oms-card__cooked" style="align-items:center;display:flex;gap:8px;">
                                    <label style="align-items:center;display:flex;font-size:12px;gap:6px;">
                                        <input type="checkbox" wire:model="excludeFromReports.{{ $dailyMeal->id }}">
                                        Exclude din rapoarte
                                    </label>
                                    <button class="oms-card__mini oms-card__mini--save" type="button" title="Salvează excluderea din rapoarte" wire:click="saveReportExclusion({{ $dailyMeal->id }})">✓</button>
                                </div>
                            @endif

                            @php($teams = $this->teamsByMeal[$dailyMeal->id] ?? [])
                            @php($people = $this->volunteersByMeal[$dailyMeal->id] ?? [])
                            @php($fund = $this->foodFundByDate[$dailyMeal->meal_date->toDateString()] ?? null)
                            @php($donationsForDay = $this->donationsByDate[$dailyMeal->meal_date->toDateString()] ?? null)
                            @php($uncovered = $this->uncoveredRoles[$dailyMeal->meal_date->toDateString()] ?? null)

                            @if ($this->canSeePeople($dailyMeal))
                            @if ($teams !== [])
                                <div>
                                    <p class="oms-card__label">Echipe</p>
                                    <p class="oms-card__value">
                                        @foreach ($teams as $team)
                                            {{ $team->name }}@if ($team->starts_at && $team->ends_at) ({{ substr((string) $team->starts_at, 0, 5) }}-{{ substr((string) $team->ends_at, 0, 5) }})@endif{{ ! $loop->last ? ',' : '' }}
                                        @endforeach
                                    </p>
                                </div>
                            @endif

                            @if ($people !== [])
                                <div>
                                    <p class="oms-card__label">Persoane ({{ count($people) }})</p>
                                    <p class="oms-card__value">
                                        @foreach ($people as $volunteer)
                                            {{ $volunteer->name }} ({{ is_array($volunteer->roles) && $volunteer->roles !== [] ? implode(', ', $volunteer->roles) : ($volunteer->role ?? '-') }}){{ $volunteer->has_allergies ? ' ⚠' : '' }}{{ ! $loop->last ? ',' : '' }}
                                        @endforeach
                                    </p>
                                </div>
                            @endif

                            @if ($uncovered !== null && $uncovered !== '')
                                <div class="oms-card__warnings">
                                    Roluri neacoperite: {{ $uncovered }}
                                </div>
                            @endif

                            @if ($fund !== null)
                                <div>
                                    <p class="oms-card__label">Fond alimentar (ziua)</p>
                                    <p class="oms-card__budget-result">
                                        Incasari: {{ number_format($fund['income'], 2, '.', ' ') }} RON ·
                                        Cheltuieli: {{ number_format($fund['expense'], 2, '.', ' ') }} RON ·
                                        <strong>Sold: {{ number_format($fund['balance'], 2, '.', ' ') }} RON</strong>
                                    </p>
                                </div>
                            @endif

                            @if ($donationsForDay !== null)
                                <div>
                                    <p class="oms-card__label">Donații (ziua)</p>
                                    <p class="oms-card__budget-result">
                                        Primite: {{ number_format($donationsForDay['received'], 2, '.', ' ') }} RON ·
                                        Promise: {{ number_format($donationsForDay['promised'], 2, '.', ' ') }} RON ·
                                        <strong>Total: {{ number_format($donationsForDay['total'], 2, '.', ' ') }} RON</strong>
                                    </p>
                                </div>
                            @endif

                            @php($deliveryDetails = $this->deliveryDetailsByDate[$dailyMeal->meal_date->toDateString()] ?? [])
                            @if ($this->canOrganize($dailyMeal) && $deliveryDetails !== [])
                                <div>
                                    <p class="oms-card__label">Păstrare și livrare</p>
                                    <div style="display:grid;gap:4px;font-size:12px;line-height:1.5;">
                                        @foreach ($deliveryDetails as $detail)
                                            <div>{{ $detail['label'] }}</div>
                                        @endforeach
                                    </div>
                                </div>
                            @endif
                            @endif

                            <div class="oms-card__actions">
                                @if ($this->canOrganize($dailyMeal))
                                    <button class="oms-card__action" type="button" wire:click="openPeople({{ $dailyMeal->id }})">Persoane ({{ count($people) }})</button>
                                    <button class="oms-card__action" type="button" wire:click="openTeams({{ $dailyMeal->id }})">Echipe ({{ count($teams) }})</button>
                                @endif
                                @if ($this->canSeePeople($dailyMeal))
                                    <button
                                        class="oms-card__action"
                                        type="button"
                                        x-data
                                        x-on:click="navigator.clipboard.writeText(@js($this->whatsappMessages['days'][$dailyMeal->id] ?? '')); $wire.call('notifyMessageCopied')"
                                    >Copiaza mesajul</button>
                                    <a
                                        class="oms-card__action"
                                        href="https://wa.me/?text={{ rawurlencode($this->whatsappMessages['days'][$dailyMeal->id] ?? '') }}"
                                        target="_blank"
                                        rel="noopener"
                                    >WhatsApp</a>
                                @endif
                            </div>

                            @if ($dailyMeal->lastEditor() !== null && $this->canSeeFinancials($dailyMeal))
                                @php($editor = $dailyMeal->lastEditor())
                                <p class="oms-card__budget-result">
                                    <strong>Modificat de:</strong>
                                    {{ auth()->user()?->isAdmin() ? $editor->name : ($editor->isCoordinator() ? 'coordonator' : $editor->role) }}
                                    · {{ $dailyMeal->updated_at?->translatedFormat('d M Y H:i') }}
                                </p>
                            @endif
                            @if ($this->canViewFullMeal($dailyMeal))
                                <a class="oms-card__print" href="{{ route('daily-meal-preparation-sheets.show', $dailyMeal) }}" target="_blank">Printeaza ziua</a>
                            @endif
                                        @if ($this->selectedWeek && $this->canSeeRecipeReminder($this->selectedWeek) && $this->recommendedMainMenus !== [])
                <div class="oms-card" style="margin-bottom:16px;">
                    <div class="oms-card__header">
                        <div>
                            <p class="oms-card__label">Recomandari pentru diversitate (fel principal)</p>
                            <p class="oms-card__meta">Top 5 retete neplanificate in viitor, cu prioritate pentru cele nefolosite recent.</p>
                        </div>
                    </div>
                    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:10px;padding:0 16px 16px;">
                        @foreach ($this->recommendedMainMenus as $rec)
                            @php($status = $rec['color'] === 'red' ? '[RECENT]' : ($rec['color'] === 'yellow' ? '[ATENTIE]' : '[RECOMANDAT]'))
                            <div style="border:1px solid #e5e7eb;border-radius:12px;padding:10px 12px;background:#fff;">
                                <div style="font-weight:700;color:#0f172a;margin-bottom:4px;">{{ $status }} {{ $rec['name'] }}</div>
                                <div style="font-size:12px;color:#475569;line-height:1.4;">
                                    {{ $rec['label'] }}
                                    @if (($rec['future_count'] ?? 0) > 0)
                                        <br>Planificata in viitor: {{ $rec['future_count'] }}
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif

@if (auth()->user()?->isAdmin())
                                <div class="oms-card__actions">
                                    <button class="oms-card__action" type="button" wire:click="openMoveDay({{ $dailyMeal->id }})">Mută ziua</button>
                                    <button class="oms-card__action" type="button" wire:click="openFreeDay({{ $dailyMeal->id }})">Zi liberă</button>
                                </div>
                            @endif
                        </footer>
                    </article>
                @endforeach
            </div>

            @if ($this->canSeeWeekFinancials($this->selectedWeek))
            @php($weekTotal = collect($this->dailyCosts)->sum('total_cost'))
            @php($weekMissing = collect($this->dailyCosts)->where('has_missing_prices', true)->count())
            <div class="oms-card" style="margin-top:20px;min-height:0;">
                <footer class="oms-card__footer">
                    <p class="oms-card__label">Sumar financiar saptamanal</p>
                    <p class="oms-card__budget-result">
                        <strong>Cost estimat total:</strong> {{ number_format($weekTotal, 2, '.', ' ') }} RON
                        @if ($weekMissing > 0)
                            · {{ $weekMissing }} {{ $weekMissing === 1 ? 'zi are' : 'zile au' }} preturi lipsa (cost partial)
                        @endif
                    </p>
                    <p class="oms-card__budget-result">
                        <strong>Donații primite:</strong> {{ number_format($this->weeklyDonations['received'], 2, '.', ' ') }} RON ·
                        <strong>Donații promise:</strong> {{ number_format($this->weeklyDonations['promised'], 2, '.', ' ') }} RON ·
                        <strong>Acoverire:</strong> {{ number_format($this->weeklyDonations['coverage_percent'], 1, '.', ' ') }}% ·
                        <strong>Rămas de acoperit:</strong> {{ number_format($this->weeklyDonations['remaining'], 2, '.', ' ') }} RON
                    </p>
                </footer>
            </div>
            @endif
        @else
            <div class="oms-calendar__empty">Nu exista saptamani disponibile pentru acest cont.</div>
        @endif

        @if ($suggestWeekId !== null)
            <div class="oms-modal">
                <div class="oms-modal__panel">
                    <h2 class="oms-modal__title">Sugereaza meniul</h2>
                    <p class="oms-modal__hint">Completeaza automat doar zilele goale din saptamanii selectata, folosind rotatia existenta. Zilele cu meniu deja ales nu sunt modificate.</p>
                    <div class="oms-modal__buttons">
                        <button class="oms-modal__cancel" type="button" wire:click="closeSchedulingAction">Renunta</button>
                        <button class="oms-modal__confirm" type="button" wire:click="suggestMenus">Sugereaza</button>
                    </div>
                </div>
            </div>
        @endif

        @if ($showProgramPeriod)
            <div class="oms-modal" style="overflow-y: auto;">
                <div class="oms-modal__panel" style="max-width: 980px; width: 95%; max-height: 92vh; overflow-y: auto;">
                    <h2 class="oms-modal__title">Programeaza perioada</h2>
                    <p class="oms-modal__hint">Alege intervalul, zilele lucratoare si zilele libere. Previzualizarea nu modifica nimic. Aplicarea se face intr-o singura tranzactie: saptamanile se numeroteaza cronologic, congregatiile se rotesc in ordinea configurata, felul principal respecta pauza de 10 zile, iar ciorba este plasata pe a 2-a si a 4-a masa, cu doua ciorbe diferite pe saptamana.</p>

                    <div class="oms-modal__row" style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px;">
                        <div>
                            <label class="oms-modal__label" for="program-from">De la</label>
                            <input class="oms-card__input" id="program-from" type="date" wire:model.live="programFrom">
                            @error('programFrom')<p class="oms-card__error">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label class="oms-modal__label" for="program-to">Pana la</label>
                            <input class="oms-card__input" id="program-to" type="date" wire:model.live="programTo">
                            @error('programTo')<p class="oms-card__error">{{ $message }}</p>@enderror
                        </div>
                    </div>

                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px; margin-top: 12px;">
                        <div>
                            <span class="oms-modal__label">Zile lucratoare</span>
                            <label style="display: flex; align-items: center; gap: 8px; margin-top: 6px;">
                                <input type="checkbox" checked disabled> Luni - Vineri
                            </label>
                            <label style="display: flex; align-items: center; gap: 8px; margin-top: 6px;">
                                <input type="checkbox" wire:model.live="programIncludeSaturday"> Include sambata
                            </label>
                        </div>
                        <div>
                            <span class="oms-modal__label">Mod aplicare</span>
                            <label style="display: flex; align-items: center; gap: 8px; margin-top: 6px;">
                                <input type="radio" value="replace" wire:model.live="programMode"> Inlocuieste tot
                            </label>
                            <label style="display: flex; align-items: center; gap: 8px; margin-top: 6px;">
                                <input type="radio" value="adjust" wire:model.live="programMode"> Ajusteaza perioada (doar capetele)
                            </label>
                            <label style="display: flex; align-items: center; gap: 8px; margin-top: 10px;">
                                <input type="checkbox" wire:model.live="programReuseMenus"> Pastreaza meniurile existente pe zilele care raman
                            </label>
                        </div>
                    </div>

                    <div style="margin-top: 14px; border-top: 1px solid rgba(15,23,42,0.08); padding-top: 12px;">
                        <span class="oms-modal__label">Zile libere</span>
                        <p class="oms-modal__hint" style="margin-top: 4px;">Sugestiile legale sunt bifate automat. Debifeaza ce nu se aplica sau adauga alte zile libere.</p>
                        <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(190px, 1fr)); gap: 6px 14px; margin-top: 8px;">
                            @foreach ($programSuggestedHolidays as $holidayDate)
                                <label style="display: flex; align-items: center; gap: 8px;">
                                    <input type="checkbox" wire:model.live="programHolidays.{{ $holidayDate }}">
                                    <span>{{ \Carbon\CarbonImmutable::parse($holidayDate)->format('d.m.Y') }}</span>
                                </label>
                            @endforeach
                        </div>

                        @php($extraHolidays = collect(array_keys($programHolidays))->diff($programSuggestedHolidays)->values())
                        @if ($extraHolidays->isNotEmpty())
                            <div style="display: flex; flex-wrap: wrap; gap: 8px; margin-top: 10px;">
                                @foreach ($extraHolidays as $holidayDate)
                                    <span style="display: inline-flex; align-items: center; gap: 6px; padding: 4px 10px; border-radius: 999px; background: rgba(15,23,42,0.06);">
                                        {{ \Carbon\CarbonImmutable::parse($holidayDate)->format('d.m.Y') }}
                                        <button type="button" wire:click="removeProgramHoliday('{{ $holidayDate }}')" style="background: none; border: 0; cursor: pointer; color: #b91c1c;" title="Elimina">&times;</button>
                                    </span>
                                @endforeach
                            </div>
                        @endif

                        <div style="display: flex; flex-wrap: wrap; gap: 8px; align-items: end; margin-top: 10px;">
                            <div>
                                <label class="oms-modal__label" for="program-new-holiday">Adauga zi libera</label>
                                <input class="oms-card__input" id="program-new-holiday" type="date" wire:model="programNewHoliday">
                                @error('programNewHoliday')<p class="oms-card__error">{{ $message }}</p>@enderror
                            </div>
                            <button class="oms-calendar__report oms-calendar__report--secondary" type="button" wire:click="addProgramHoliday">Adauga</button>
                        </div>
                    </div>

                    @if (! empty($programPreview['error']))
                        <p class="oms-card__error" style="margin-top: 12px;">{{ $programPreview['error'] }}</p>
                    @endif

                    <div class="oms-modal__buttons" style="margin-top: 14px;">
                        <button class="oms-modal__cancel" type="button" wire:click="closeProgramPeriod">Renunta</button>
                        <button class="oms-modal__confirm" type="button" wire:click="previewProgramPeriod">Previzualizeaza</button>
                        <button class="oms-modal__confirm" type="button" wire:click="applyProgramPeriod">Aplica perioada</button>
                    </div>

                    @if ($programPreview !== null && empty($programPreview['error']))
                        <div style="margin-top: 16px;">
                            <p class="oms-modal__hint">
                                Saptamani: <strong>{{ count($programPreview['weeks']) }}</strong>
                                · Zile noi: <strong>{{ $programPreview['created_days'] }}</strong>
                                · Zile pastrate: <strong>{{ $programPreview['kept_days'] }}</strong>
                                · Zile sterse: <strong>{{ $programPreview['deleted_days'] }}</strong>
                                · Diferenta cost/portie intre saptamani: <strong>{{ number_format($programPreview['spread'], 2) }} lei</strong>
                                @if ($programPreview['has_missing_prices'])
                                    · <span class="oms-card__error">Unele retete nu au preturi configurate</span>
                                @endif
                            </p>

                            @foreach ($programPreview['weeks'] as $weekPlan)
                                <div style="margin-top: 12px; border: 1px solid rgba(15,23,42,0.08); border-radius: 10px; overflow: hidden;">
                                    <div style="background: rgba(15,23,42,0.02); padding: 8px 12px; display: flex; flex-wrap: wrap; gap: 8px; justify-content: space-between;">
                                        <strong>Saptamana {{ $weekPlan['week_number'] }} ({{ $weekPlan['start'] }} – {{ $weekPlan['end'] }})</strong>
                                        <span>{{ $weekPlan['congregation'] ?? 'Fara congregatie' }} · Cost/portie: {{ number_format($weekPlan['cost_per_portion'], 2) }} lei</span>
                                    </div>
                                    <table style="width: 100%; border-collapse: collapse; font-size: 13px;">
                                        <thead>
                                            <tr style="background: rgba(15,23,42,0.01);">
                                                <th style="text-align: left; padding: 6px 12px;">Data</th>
                                                <th style="text-align: left; padding: 6px 12px;">Fel principal</th>
                                                <th style="text-align: left; padding: 6px 12px;">Ciorba</th>
                                                <th style="text-align: left; padding: 6px 12px;">Stare</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @foreach ($weekPlan['days'] as $dayPlan)
                                                <tr style="border-top: 1px solid rgba(15,23,42,0.06); {{ $dayPlan['status'] === 'new' ? 'background: rgba(22,163,74,0.04);' : '' }}">
                                                    <td style="padding: 6px 12px;">{{ $dayPlan['date'] }}</td>
                                                    <td style="padding: 6px 12px;">{{ $dayPlan['is_free_day'] ? 'Zi libera' : ($dayPlan['main'] ?? '—') }}</td>
                                                    <td style="padding: 6px 12px;">{{ $dayPlan['is_free_day'] ? '—' : ($dayPlan['soup'] ?? '—') }}</td>
                                                    <td style="padding: 6px 12px;">
                                                        @if ($dayPlan['is_free_day'])
                                                            libera
                                                        @elseif ($dayPlan['status'] === 'protected')
                                                            protejata
                                                        @elseif ($dayPlan['status'] === 'new')
                                                            noua
                                                        @elseif ($dayPlan['reused'])
                                                            pastrata
                                                        @else
                                                            existenta
                                                        @endif
                                                    </td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            @endforeach

                            <div style="margin-top: 16px;">
                                <strong>Se vor sterge</strong>
                                @if (empty($programPreview['deleted']))
                                    <p class="oms-modal__hint">Nicio zi programata nu va fi stearsa.</p>
                                @else
                                    @foreach ($programPreview['deleted'] as $deletedWeek)
                                        <div style="margin-top: 8px; padding: 8px 12px; border: 1px solid rgba(185,28,28,0.18); border-radius: 10px; background: rgba(185,28,28,0.03);">
                                            <strong>Saptamana {{ $deletedWeek['week_number'] ?? '—' }} ({{ $deletedWeek['start'] }} – {{ $deletedWeek['end'] }})</strong>
                                            <ul style="margin: 6px 0 0 18px; padding: 0;">
                                                @foreach ($deletedWeek['days'] as $deletedDay)
                                                    <li>{{ $deletedDay['date'] }} · {{ $deletedDay['main'] ?? 'fara fel principal' }} · {{ $deletedDay['soup'] ?? 'fara ciorba' }}</li>
                                                @endforeach
                                            </ul>
                                        </div>
                                    @endforeach
                                @endif
                            </div>

                            @if (! empty($programPreview['protected']))
                                <div style="margin-top: 16px; padding: 10px 12px; border: 1px solid rgba(180,83,9,0.25); border-radius: 10px; background: rgba(180,83,9,0.04);">
                                    <strong>Zile protejate</strong>
                                    <p class="oms-modal__hint">Aceste zile au oameni, echipe, contributii sau consum confirmat si nu sunt modificate implicit.</p>
                                    @foreach ($programPreview['protected'] as $protectedDay)
                                        <p style="margin: 6px 0; font-size: 13px;">
                                            {{ $protectedDay['date'] }} · {{ $protectedDay['main'] ?? 'fara fel principal' }}
                                            · oameni: <strong>{{ $protectedDay['people'] }}</strong>
                                            · echipe: <strong>{{ $protectedDay['teams'] }}</strong>
                                            · contributii: <strong>{{ $protectedDay['contributions'] }}</strong>
                                            @if ($protectedDay['will_delete'])
                                                · <span class="oms-card__error">se va sterge</span>
                                            @endif
                                        </p>
                                    @endforeach
                                    <label class="oms-modal__label" for="program-delete-confirmation" style="margin-top: 10px;">Pentru a sterge si zilele protejate, scrie STERGE</label>
                                    <input class="oms-card__input" id="program-delete-confirmation" type="text" wire:model.live="programDeleteProtectedConfirmation" autocomplete="off">
                                </div>
                            @endif
                        </div>
                    @endif
                </div>
            </div>
        @endif

        @if ($newDishMealId !== null)
            <div class="oms-modal">
                <div class="oms-modal__panel">
                    <h2 class="oms-modal__title">Fel nou</h2>
                    <p class="oms-modal__hint">Creeaza un fel care se adauga in catalog si se selecteaza automat pe aceasta zi. Tipul este preluat din locul de unde ai pornit.</p>
                    <div class="oms-modal__row">
                        <label class="oms-modal__label" for="new-dish-name">Denumire</label>
                        <input class="oms-card__input" id="new-dish-name" type="text" wire:model="newDishName" placeholder="ex. Sarmale">
                        @error('newDishName')<p class="oms-card__error">{{ $message }}</p>@enderror
                    </div>
                    <p class="oms-modal__hint">Tip: {{ ['main' => 'fel principal', 'soup' => 'ciorba', 'dessert' => 'desert / gustare'][$newDishType] ?? $newDishType }}</p>
                    <div class="oms-modal__buttons">
                        <button class="oms-modal__cancel" type="button" wire:click="closeNewDish">Renunta</button>
                        <button class="oms-modal__confirm" type="button" wire:click="createDish">Creeaza fel</button>
                    </div>
                </div>
            </div>
        @endif

        @if ($pendingWorkingDayMealId !== null)
            <div class="oms-modal">
                <div class="oms-modal__panel">
                    <h2 class="oms-modal__title">Scoate ziua din program</h2>
                    <p class="oms-modal__hint">Ziua {{ $pendingWorkingDayDate ? \Carbon\CarbonImmutable::parse($pendingWorkingDayDate)->format('d.m.Y') : '' }} are deja meniu, portii sau plan de aprovizionare. Daca o scoti, se sterg masa si planurile asociate. Cheltuielile din fondul alimentar raman neschimbate.</p>
                    <div class="oms-modal__buttons">
                        <button class="oms-modal__cancel" type="button" wire:click="closeSchedulingAction">Renunta</button>
                        <button class="oms-modal__danger" type="button" wire:click="confirmDeleteWorkingDay">Sterge ziua</button>
                    </div>
                </div>
            </div>
        @endif

        @if ($moveDayMealId !== null)
            <div class="oms-modal">
                <div class="oms-modal__panel">
                    <h2 class="oms-modal__title">Mută ziua</h2>
                    <p class="oms-modal__hint">Alege data noua. Retetele zilei raman neschimbate; vei primi doar avertizari daca rotatia iese din ritm.</p>
                    <div class="oms-modal__row">
                        <label class="oms-modal__label" for="move-day-date">Data noua</label>
                        <input class="oms-card__input" id="move-day-date" type="date" wire:model="moveDayDate">
                        @error('moveDayDate')<p class="oms-card__error">{{ $message }}</p>@enderror
                    </div>
                    <div class="oms-modal__buttons">
                        <button class="oms-modal__cancel" type="button" wire:click="closeSchedulingAction">Renunta</button>
                        <button class="oms-modal__confirm" type="button" wire:click="moveDay">Mută ziua</button>
                    </div>
                </div>
            </div>
        @endif

        @if ($moveWeekId !== null)
            <div class="oms-modal">
                <div class="oms-modal__panel">
                    <h2 class="oms-modal__title">Mută săptămâna</h2>
                    <p class="oms-modal__hint">Muta toate zilele saptamanii cu numarul de zile ales. Meniurile si bugetele raman pe zilele respective.</p>
                    <div class="oms-modal__row">
                        <label class="oms-modal__label" for="move-week-days">Numar de zile</label>
                        <input class="oms-card__input" id="move-week-days" type="number" inputmode="numeric" min="-30" max="30" wire:model="moveWeekDays">
                        @error('moveWeekDays')<p class="oms-card__error">{{ $message }}</p>@enderror
                    </div>
                    <div class="oms-modal__buttons">
                        <button class="oms-modal__cancel" type="button" wire:click="closeSchedulingAction">Renunta</button>
                        <button class="oms-modal__confirm" type="button" wire:click="moveWeek">Mută săptămâna</button>
                    </div>
                </div>
            </div>
        @endif

        @if ($weekChangeMode !== null)
            <div class="oms-modal">
                <div class="oms-modal__panel" style="max-width: 620px; width: 95%;">
                    <h2 class="oms-modal__title">{{ $weekChangeMode === 'move' ? 'Schimbă congregația săptămânii' : 'Interschimbă două săptămâni' }}</h2>
                    <p class="oms-modal__hint">Previzualizează înainte de a aplica. Persoanele și echipele de lucru se scot din zile; contribuțiile și tranzacțiile de fond rămân pe zi, cu o notă. Motivul este obligatoriu și se salvează în jurnal.</p>

                    @if ($weekChangeMode === 'move')
                        <div class="oms-modal__row">
                            <label class="oms-modal__label" for="week-change-congregation">Congregația nouă</label>
                            <select class="oms-card__select" id="week-change-congregation" wire:model="weekChangeTargetCongregationId">
                                <option value="">- alege -</option>
                                @foreach ($this->congregationOptions as $congregation)
                                    <option value="{{ $congregation->id }}">{{ $congregation->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    @else
                        <div class="oms-modal__row">
                            <label class="oms-modal__label" for="week-change-second-week">Săptămâna cu care se schimbă</label>
                            <select class="oms-card__select" id="week-change-second-week" wire:model="weekChangeSecondWeekId">
                                <option value="">- alege -</option>
                                @foreach ($this->otherWeeks as $week)
                                    <option value="{{ $week->id }}">Săptămâna {{ $week->week_number }} · {{ $week->periodLabel() }} · {{ $week->congregation?->name ?? 'fără congregație' }}</option>
                                @endforeach
                            </select>
                        </div>
                    @endif

                    <button class="oms-modal__cancel" type="button" wire:click="previewWeekChange">Previzualizează</button>

                    @if ($weekChangePreview)
                        <div style="background:#f4f7f5;border-radius:8px;padding:12px;display:grid;gap:6px;font-size:13px;">
                            <p style="margin:0;"><strong>{{ $weekChangePreview['from'] ?? 'fără congregație' }}</strong> → <strong>{{ $weekChangePreview['to'] ?? 'fără congregație' }}</strong></p>
                            <p style="margin:0;">Zile afectate: {{ count($weekChangePreview['days']) }} · Persoane: {{ $weekChangePreview['people'] }} · Echipe: {{ $weekChangePreview['work_teams'] }} · Contribuții păstrate: {{ $weekChangePreview['contributions'] }}</p>
                            <ul style="margin:0 0 0 18px;padding:0;">
                                @foreach ($weekChangePreview['days'] as $day)
                                    <li>{{ $day['date'] ?? '-' }} · {{ $day['congregation'] ?? '-' }} · {{ $day['people'] }} persoane @if ($day['cooked']) · <span style="color:#b45309;">gătit / cost real</span> @endif</li>
                                @endforeach
                            </ul>
                            @if ($weekChangePreview['has_cooked'])
                                <label class="oms-modal__radio" style="color:#b45309;">
                                    <input type="checkbox" wire:model="weekChangeConfirmCooked">
                                    Confirm că vreau să mut și zilele care au deja cost real sau au fost gătite.
                                </label>
                                @error('weekChangeConfirmCooked')<p class="oms-card__error">{{ $message }}</p>@enderror
                            @endif
                        </div>
                    @endif

                    <div class="oms-modal__row">
                        <label class="oms-modal__label" for="week-change-reason">Motivul (obligatoriu)</label>
                        <textarea class="oms-card__input" id="week-change-reason" rows="3" wire:model="weekChangeReason"></textarea>
                        @error('weekChangeReason')<p class="oms-card__error">{{ $message }}</p>@enderror
                    </div>

                    <div class="oms-modal__buttons">
                        <button class="oms-modal__cancel" type="button" wire:click="closeWeekChange">Renunță</button>
                        <button class="oms-modal__confirm" type="button" wire:click="applyWeekChange">Aplică</button>
                    </div>
                </div>
            </div>
        @endif

        @if ($showWeekChangeRequest)
            <div class="oms-modal">
                <div class="oms-modal__panel">
                    <h2 class="oms-modal__title">Cere schimbarea săptămânii</h2>
                    <p class="oms-modal__hint">Trimite administratorilor o cerere motivată. Poți propune o altă congregație sau o altă săptămână.</p>

                    <div class="oms-modal__row">
                        <label class="oms-modal__label" for="request-congregation">Congregația dorită (opțional)</label>
                        <select class="oms-card__select" id="request-congregation" wire:model="weekChangeRequestPreferredCongregationId">
                            <option value="">- fără preferință -</option>
                            @foreach ($this->congregationOptions as $congregation)
                                <option value="{{ $congregation->id }}">{{ $congregation->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="oms-modal__row">
                        <label class="oms-modal__label" for="request-week">Săptămâna dorită (opțional)</label>
                        <select class="oms-card__select" id="request-week" wire:model="weekChangeRequestPreferredWeekId">
                            <option value="">- fără preferință -</option>
                            @foreach ($this->otherWeeks as $week)
                                <option value="{{ $week->id }}">Săptămâna {{ $week->week_number }} · {{ $week->periodLabel() }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="oms-modal__row">
                        <label class="oms-modal__label" for="request-reason">Motivul (obligatoriu)</label>
                        <textarea class="oms-card__input" id="request-reason" rows="3" wire:model="weekChangeRequestReason"></textarea>
                        @error('weekChangeRequestReason')<p class="oms-card__error">{{ $message }}</p>@enderror
                    </div>

                    @if ($this->myWeekChangeRequests->isNotEmpty())
                        <div style="display:grid;gap:6px;font-size:13px;">
                            <span class="oms-modal__label">Cererile mele recente</span>
                            @foreach ($this->myWeekChangeRequests as $request)
                                <p style="margin:0;">
                                    Săptămâna {{ $request->week?->week_number ?? '-' }} · {{ $request->statusLabel() }}
                                    @if ($request->preferredCongregation) · {{ $request->preferredCongregation->name }} @endif
                                    @if ($request->preferredWeek) · schimb cu săpt. {{ $request->preferredWeek->week_number }} @endif
                                </p>
                            @endforeach
                        </div>
                    @endif

                    <div class="oms-modal__buttons">
                        <button class="oms-modal__cancel" type="button" wire:click="closeWeekChangeRequest">Renunță</button>
                        <button class="oms-modal__confirm" type="button" wire:click="submitWeekChangeRequest">Trimite cererea</button>
                    </div>
                </div>
            </div>
        @endif

        @if ($dayChangeMealId !== null)
            <div class="oms-modal">
                <div class="oms-modal__panel">
                    <h2 class="oms-modal__title">Cere schimbarea congregației zilei</h2>
                    <p class="oms-modal__hint">Cererea este aprobată de administrator. Se schimbă doar congregațiile contribuitoare, nu congregația care gătește.</p>

                    @if (! $this->dayChangeIsContributorOnly())
                        <div class="oms-modal__row">
                            <label class="oms-modal__label" for="day-change-type">Tipul schimbării</label>
                            <select class="oms-card__select" id="day-change-type" wire:model="dayChangeType">
                                <option value="replace">Înlocuiește o congregație</option>
                                <option value="swap">Interschimbă cu altă zi</option>
                            </select>
                        </div>
                    @endif

                    <div class="oms-modal__row">
                        <label class="oms-modal__label" for="day-change-from">Congregația de înlocuit</label>
                        <select class="oms-card__select" id="day-change-from" wire:model="dayChangeFromCongregationId">
                            <option value="">- alege -</option>
                            @foreach ($this->dayChangeFromOptions as $congregation)
                                <option value="{{ $congregation->id }}">{{ $congregation->name }}</option>
                            @endforeach
                        </select>
                        @error('dayChangeFromCongregationId')<p class="oms-card__error">{{ $message }}</p>@enderror
                    </div>

                    @if ($dayChangeType === 'swap')
                        <div class="oms-modal__row">
                            <label class="oms-modal__label" for="day-change-second-day">Ziua cu care se face schimbul</label>
                            <select class="oms-card__select" id="day-change-second-day" wire:model="dayChangeSecondMealId">
                                <option value="">- alege -</option>
                                @foreach ($this->applyToDayOptions as $id => $label)
                                    <option value="{{ $id }}">{{ $label }}</option>
                                @endforeach
                            </select>
                            @error('dayChangeSecondMealId')<p class="oms-card__error">{{ $message }}</p>@enderror
                        </div>
                        <div class="oms-modal__row">
                            <label class="oms-modal__label" for="day-change-second-congregation">Congregația din ziua a doua</label>
                            <select class="oms-card__select" id="day-change-second-congregation" wire:model="dayChangeSecondCongregationId">
                                <option value="">- alege -</option>
                                @foreach ($this->dayChangeToOptions as $congregation)
                                    <option value="{{ $congregation->id }}">{{ $congregation->name }}</option>
                                @endforeach
                            </select>
                            @error('dayChangeSecondCongregationId')<p class="oms-card__error">{{ $message }}</p>@enderror
                        </div>
                    @else
                        <div class="oms-modal__row">
                            <label class="oms-modal__label" for="day-change-to">Congregația nouă</label>
                            <select class="oms-card__select" id="day-change-to" wire:model="dayChangeToCongregationId">
                                <option value="">- alege -</option>
                                @foreach ($this->dayChangeToOptions as $congregation)
                                    <option value="{{ $congregation->id }}">{{ $congregation->name }}</option>
                                @endforeach
                            </select>
                            @error('dayChangeToCongregationId')<p class="oms-card__error">{{ $message }}</p>@enderror
                        </div>
                    @endif

                    <div class="oms-modal__row">
                        <label class="oms-modal__label" for="day-change-reason">Motivul (obligatoriu)</label>
                        <textarea class="oms-card__input" id="day-change-reason" rows="3" wire:model="dayChangeReason"></textarea>
                        @error('dayChangeReason')<p class="oms-card__error">{{ $message }}</p>@enderror
                    </div>

                    <div class="oms-modal__buttons">
                        <button class="oms-modal__cancel" type="button" wire:click="closeDayChange">Renunță</button>
                        <button class="oms-modal__confirm" type="button" wire:click="submitDayChange">Trimite cererea</button>
                    </div>
                </div>
            </div>
        @endif

        @if ($freeDayMealId !== null)
            <div class="oms-modal">
                <div class="oms-modal__panel">
                    <h2 class="oms-modal__title">Zi liberă</h2>
                    <p class="oms-modal__hint">Ziua este scoasa din rotatie (retetele se golesc). Alege daca muti si restul programului.</p>
                    <label class="oms-modal__radio">
                        <input type="radio" value="0" wire:model="freeDayShiftRest">
                        Lasă restul neschimbat
                    </label>
                    <label class="oms-modal__radio">
                        <input type="radio" value="1" wire:model="freeDayShiftRest">
                        Mută restul programului cu o zi
                    </label>
                    <div class="oms-modal__buttons">
                        <button class="oms-modal__cancel" type="button" wire:click="closeSchedulingAction">Renunta</button>
                        <button class="oms-modal__confirm" type="button" wire:click="markFreeDay">Marcheaza ziua libera</button>
                    </div>
                </div>
            </div>
        @endif
        @if ($peopleMealId !== null)
            <div class="oms-modal">
                <div class="oms-modal__panel">
                    <h2 class="oms-modal__title">Persoane, roluri si contributii</h2>
                    <p class="oms-modal__hint">Adauga persoanele zilei cu rolurile lor. O persoana poate avea mai multe roluri sau doar o contributie. Persoanele cu alergii sunt marcate cu ⚠.</p>

                    <div>
                        @foreach ($this->volunteersByMeal[$peopleMealId] ?? [] as $volunteer)
                            <div class="oms-modal__radio" style="justify-content:space-between;">
                                <span>{{ $volunteer->name }} ({{ is_array($volunteer->roles) && $volunteer->roles !== [] ? implode(', ', $volunteer->roles) : ($volunteer->role ?? '-') }}){{ $volunteer->phone ? ' · '.$volunteer->phone : '' }}{{ $volunteer->has_allergies ? ' ⚠ '.$volunteer->allergy_details : '' }}</span>
                                <span>
                                    <button class="oms-card__action" type="button" wire:click="editVolunteer({{ $volunteer->id }})">Editeaza</button>
                                    <button class="oms-card__action" type="button" wire:click="deleteVolunteer({{ $volunteer->id }})">Sterge</button>
                                </span>
                            </div>
                        @endforeach
                    </div>

                    <div class="oms-modal__row">
                        <label class="oms-modal__label" for="volunteer-name">Nume</label>
                        <input class="oms-card__input" id="volunteer-name" type="text" wire:model="volunteerName" style="font-size:15px;font-weight:600;">
                        @error('volunteerName')<p class="oms-card__error">{{ $message }}</p>@enderror
                    </div>
                    <div class="oms-modal__row">
                        <label class="oms-modal__label" for="volunteer-phone">Telefon</label>
                        <input class="oms-card__input" id="volunteer-phone" type="tel" wire:model="volunteerPhone" style="font-size:15px;font-weight:600;">
                        @error('volunteerPhone')<p class="oms-card__error">{{ $message }}</p>@enderror
                    </div>

                    <div class="oms-modal__row">
                        <span class="oms-modal__label">Roluri (pot fi mai multe)</span>
                        @foreach ($this->roleOptions as $role)
                            <label class="oms-modal__radio">
                                <input type="checkbox" value="{{ $role }}" wire:model="volunteerRoles.{{ $role }}">
                                {{ $role }}
                            </label>
                        @endforeach
                        @error('volunteerRoles')<p class="oms-card__error">{{ $message }}</p>@enderror
                    </div>

                    <label class="oms-modal__radio">
                        <input type="checkbox" wire:model.live="volunteerHasAllergies">
                        Are alergii
                    </label>
                    @if ($volunteerHasAllergies)
                        <div class="oms-modal__row">
                            <label class="oms-modal__label" for="volunteer-allergies">Detalii alergii</label>
                            <input class="oms-card__input" id="volunteer-allergies" type="text" wire:model="volunteerAllergyDetails" style="font-size:15px;font-weight:600;">
                            @error('volunteerAllergyDetails')<p class="oms-card__error">{{ $message }}</p>@enderror
                        </div>
                    @endif

                    <div class="oms-modal__row">
                        <span class="oms-modal__label">Contributie (optional)</span>
                        <input class="oms-card__input" type="number" inputmode="decimal" min="0" step="0.01" wire:model="contributionAmount" placeholder="Suma in RON" style="font-size:15px;font-weight:600;">
                        @error('contributionAmount')<p class="oms-card__error">{{ $message }}</p>@enderror
                        <select class="oms-card__select" wire:model="contributionStatus">
                            <option value="promis">Promis</option>
                            <option value="paid">Platit</option>
                        </select>
                        <input class="oms-card__input" type="text" wire:model="contributionNote" placeholder="Nota contributie" style="font-size:15px;font-weight:600;">
                    </div>

                    <div class="oms-modal__row">
                        <span class="oms-modal__label">Aplică pe alte zile</span>
                        @foreach ($this->applyToDayOptions as $mealId => $label)
                            <label class="oms-modal__radio">
                                <input type="checkbox" value="{{ $mealId }}" wire:model="applyToDays.{{ $mealId }}">
                                {{ $label }}
                            </label>
                        @endforeach
                    </div>

                    <label class="oms-modal__radio">
                        <input type="checkbox" wire:model="applyContribution">
                        Copiază și contribuția pe zilele selectate
                    </label>

                    <div class="oms-modal__buttons">
                        <button class="oms-modal__cancel" type="button" wire:click="closePeople">Inchide</button>
                        @if ($editingVolunteerId !== null)
                            <button class="oms-modal__cancel" type="button" wire:click="cancelVolunteerEdit">Anuleaza editarea</button>
                        @endif
                        <button class="oms-modal__confirm" type="button" wire:click="saveVolunteer">{{ $editingVolunteerId !== null ? 'Salveaza modificarile' : 'Adauga persoana' }}</button>
                    </div>
                </div>
            </div>
        @endif

        @if ($teamsMealId !== null)
            <div class="oms-modal">
                <div class="oms-modal__panel">
                    <h2 class="oms-modal__title">Echipe de lucru</h2>
                    <p class="oms-modal__hint">Echipele zilei cu interval orar, locatie si responsabil de aprovizionare.</p>

                    <div class="oms-modal__row">
                        <button class="oms-card__action" type="button" wire:click="copyFromPreviousDay">Copiază din ziua anterioară</button>
                    </div>

                    <div>
                        @foreach ($this->teamsByMeal[$teamsMealId] ?? [] as $team)
                            <div class="oms-modal__radio" style="justify-content:space-between;">
                                <span>{{ $team->name }}@if ($team->starts_at && $team->ends_at) ({{ substr((string) $team->starts_at, 0, 5) }}-{{ substr((string) $team->ends_at, 0, 5) }})@endif{{ $team->location ? ' · '.$team->location : '' }}</span>
                                <span>
                                    <button class="oms-card__action" type="button" wire:click="editTeam({{ $team->id }})">Editeaza</button>
                                    <button class="oms-card__action" type="button" wire:click="deleteTeam({{ $team->id }})">Sterge</button>
                                </span>
                            </div>
                        @endforeach
                    </div>

                    <div class="oms-modal__row">
                        <label class="oms-modal__label" for="team-name">Nume echipa</label>
                        <input class="oms-card__input" id="team-name" type="text" wire:model="teamName" style="font-size:15px;font-weight:600;">
                        @error('teamName')<p class="oms-card__error">{{ $message }}</p>@enderror
                    </div>
                    <div class="oms-modal__row">
                        <label class="oms-modal__label" for="team-members">Numar membri</label>
                        <input class="oms-card__input" id="team-members" type="number" inputmode="numeric" min="0" wire:model="teamMemberCount" style="font-size:15px;font-weight:600;">
                        @error('teamMemberCount')<p class="oms-card__error">{{ $message }}</p>@enderror
                    </div>
                    <div class="oms-modal__row">
                        <label class="oms-modal__label" for="team-start">De la ora</label>
                        <input class="oms-card__input" id="team-start" type="time" wire:model="teamStartsAt" style="font-size:15px;font-weight:600;">
                        @error('teamStartsAt')<p class="oms-card__error">{{ $message }}</p>@enderror
                    </div>
                    <div class="oms-modal__row">
                        <label class="oms-modal__label" for="team-end">Pana la ora</label>
                        <input class="oms-card__input" id="team-end" type="time" wire:model="teamEndsAt" style="font-size:15px;font-weight:600;">
                        @error('teamEndsAt')<p class="oms-card__error">{{ $message }}</p>@enderror
                    </div>
                    <div class="oms-modal__row">
                        <label class="oms-modal__label" for="team-location">Locatie</label>
                        <input class="oms-card__input" id="team-location" type="text" wire:model="teamLocation" style="font-size:15px;font-weight:600;">
                        @error('teamLocation')<p class="oms-card__error">{{ $message }}</p>@enderror
                    </div>
                    <div class="oms-modal__row">
                        <label class="oms-modal__label" for="team-supply">Responsabil aprovizionare</label>
                        <input class="oms-card__input" id="team-supply" type="text" wire:model="teamSupplyResponsible" style="font-size:15px;font-weight:600;">
                        @error('teamSupplyResponsible')<p class="oms-card__error">{{ $message }}</p>@enderror
                    </div>

                    <div class="oms-modal__buttons">
                        <button class="oms-modal__cancel" type="button" wire:click="closeTeams">Inchide</button>
                        @if ($editingTeamId !== null)
                            <button class="oms-modal__cancel" type="button" wire:click="cancelTeamEdit">Anuleaza editarea</button>
                        @endif
                        <button class="oms-modal__confirm" type="button" wire:click="saveTeam">{{ $editingTeamId !== null ? 'Salveaza modificarile' : 'Adauga echipa' }}</button>
                    </div>
                </div>
            </div>
        @endif

        @if ($showCreateWeek)
            <div class="oms-modal">
                <div class="oms-modal__panel">
                    <h2 class="oms-modal__title">Saptamana noua</h2>
                    <p class="oms-modal__hint">Creeaza o saptamana noua. Dupa creare, poti adauga zile prin bifarea zilelor lucratoare.</p>
                    <div class="oms-modal__row">
                        <label class="oms-modal__label" for="new-week-number">Numar saptamana</label>
                        <input class="oms-card__input" id="new-week-number" type="number" inputmode="numeric" min="1" max="520" wire:model="newWeekNumber" style="font-size:15px;font-weight:600;">
                        @error('newWeekNumber')<p class="oms-card__error">{{ $message }}</p>@enderror
                    </div>
                    <div class="oms-modal__row">
                        <label class="oms-modal__label" for="new-week-start">Data inceput (luni)</label>
                        <input class="oms-card__input" id="new-week-start" type="date" wire:model="newWeekStartDate" style="font-size:15px;font-weight:600;">
                        @error('newWeekStartDate')<p class="oms-card__error">{{ $message }}</p>@enderror
                    </div>
                    <div class="oms-modal__row">
                        <label class="oms-modal__label" for="new-week-congregation">Congregatie principala</label>
                        <select class="oms-card__select" id="new-week-congregation" wire:model="newWeekCongregationId">
                            <option value="">- alege -</option>
                            @foreach ($this->congregationOptions as $congregation)
                                <option value="{{ $congregation->id }}">{{ $congregation->name }}</option>
                            @endforeach
                        </select>
                        @error('newWeekCongregationId')<p class="oms-card__error">{{ $message }}</p>@enderror
                    </div>
                    <div class="oms-modal__buttons">
                        <button class="oms-modal__cancel" type="button" wire:click="closeCreateWeek">Renunta</button>
                        <button class="oms-modal__confirm" type="button" wire:click="createWeek">Creeaza saptamana</button>
                    </div>
                </div>
            </div>
        @endif

        @if ($pendingDeleteWeekId !== null)
            <div class="oms-modal">
                <div class="oms-modal__panel">
                    <h2 class="oms-modal__title">Șterge săptămâna</h2>
                    <p class="oms-modal__hint">Se sterg saptamana si toate zilele ei, cu planurile de aprovizionare si echipele asociate. Cheltuielile din fondul alimentar raman neschimbate. Actiunea nu poate fi anulata.</p>
                    <div class="oms-modal__buttons">
                        <button class="oms-modal__cancel" type="button" wire:click="closeDeleteWeek">Renunta</button>
                        <button class="oms-modal__danger" type="button" wire:click="confirmDeleteWeek">Șterge săptămâna</button>
                    </div>
                </div>
            </div>
        @endif
        @if ($showPlanPdf)
            <div class="oms-modal">
                <div class="oms-modal__panel">
                    <h2 class="oms-modal__title">Descarcă PDF planul săptămânii</h2>
                    <p class="oms-modal__hint">Raportul conține zilele, felurile, porțiile, rolurile și persoanele de contact pentru săptămâna {{ $this->selectedWeek?->week_number }}. Documentul este privat și nu include contribuțiile persoanelor.</p>
                    <div class="oms-modal__row">
                        <label class="oms-modal__radio">
                            <input type="checkbox" wire:model.live="includePhones">
                            Include telefoane
                        </label>
                    </div>
                    <div class="oms-modal__buttons">
                        <button class="oms-modal__cancel" type="button" wire:click="closePlanPdf">Renunta</button>
                        <a
                            class="oms-modal__confirm oms-modal__confirm--link"
                            href="{{ route('weekly-plan-pdfs.show', ['week' => $this->selectedWeek, 'include_phones' => $this->includePhones ? 1 : 0]) }}"
                            target="_blank"
                            rel="noopener"
                        >Descarca</a>
                    </div>
                </div>
            </div>
        @endif
    </div>
</x-filament-panels::page>

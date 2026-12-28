@php
    $fieldValue = fn (string $key, string|int $default) => is_scalar(old($key)) ? old($key) : $default;
    $modes = ['range', 'day', 'year'];
    $requestedMode = $fieldValue('period', $period->mode);
    $mode = in_array($requestedMode, $modes, true) ? $requestedMode : 'range';
    $lastYear = $today->year - 1;
    $isCurrentMonth = $period->mode === 'month';
    $isLastYear = $period->mode === 'year' && $period->start->year === $lastYear;
    $hasPeriodErrors = $errors->dashboardPeriod->any();
    $dateFormat = app()->isLocale('fr') ? 'Do MMMM YYYY' : 'D MMMM YYYY';
    $fromLabel = $period->start->locale(app()->getLocale())->isoFormat($dateFormat);
    $toLabel = $period->end->locale(app()->getLocale())->isoFormat($dateFormat);
@endphp

<div class="dashboard-card dashboard-period">
    <div class="dashboard-period-bar">
        <div class="dashboard-period-heading">
            <h2 id="dashboard-activity-title">{{ __('admin_dashboard.activity') }}</h2>
            <p class="dashboard-meta mb-0" id="dashboard-period-summary">
                <i class="bi bi-calendar3" aria-hidden="true"></i>
                @if ($period->start->equalTo($period->end))
                    <time datetime="{{ $period->start->toDateString() }}">{{ $fromLabel }}</time>
                @else
                    {{ __('admin_dashboard.period_dates', ['from' => $fromLabel, 'to' => $toLabel]) }}
                @endif
            </p>
        </div>

        <nav class="dashboard-period-shortcuts" aria-label="{{ __('admin_dashboard.period_shortcuts') }}">
            <a class="dashboard-button" href="{{ route('admin.dashboard') }}" @if ($isCurrentMonth) aria-current="true" @endif>
                {{ __('admin_dashboard.period_month') }}
            </a>
            <a class="dashboard-button" href="{{ route('admin.dashboard', ['period' => 'year', 'year' => $lastYear]) }}" @if ($isLastYear) aria-current="true" @endif>
                {{ __('admin_dashboard.period_last_year') }}
            </a>
        </nav>
    </div>

    <details class="dashboard-period-custom dashboard-details" @if ($hasPeriodErrors || (! $isCurrentMonth && ! $isLastYear)) open @endif>
        <summary>
            {{ __('admin_dashboard.other_period') }}
            <i class="bi bi-chevron-down" aria-hidden="true"></i>
        </summary>
        <form method="GET" action="{{ route('admin.dashboard') }}" class="dashboard-period-form" data-dashboard-period aria-describedby="dashboard-period-summary">
            <label class="dashboard-period-field">
                <span>{{ __('admin_dashboard.period') }}</span>
                <select name="period" class="form-select">
                    @foreach ($modes as $option)
                        <option value="{{ $option }}" @selected($mode === $option)>{{ __('admin_dashboard.period_'.$option) }}</option>
                    @endforeach
                </select>
            </label>
            <label class="dashboard-period-field" data-period-field="year">
                <span>{{ __('admin_dashboard.year') }}</span>
                <input name="year" type="number" min="1900" max="{{ $today->year }}" step="1" class="form-control"
                       value="{{ $fieldValue('year', $period->mode === 'year' ? $period->start->year : $lastYear) }}">
            </label>
            <label class="dashboard-period-field" data-period-field="day">
                <span>{{ __('admin_dashboard.date') }}</span>
                <input name="date" type="date" min="1900-01-01" max="{{ $today->toDateString() }}" class="form-control"
                       value="{{ $fieldValue('date', $period->mode === 'day' ? $period->start->toDateString() : $today->toDateString()) }}">
            </label>
            <label class="dashboard-period-field" data-period-field="range">
                <span>{{ __('admin_dashboard.from') }}</span>
                <input name="from" type="date" min="1900-01-01" max="{{ $today->toDateString() }}" class="form-control"
                       value="{{ $fieldValue('from', $period->start->toDateString()) }}">
            </label>
            <label class="dashboard-period-field" data-period-field="range">
                <span>{{ __('admin_dashboard.to') }}</span>
                <input name="to" type="date" min="1900-01-01" max="{{ $today->toDateString() }}" class="form-control"
                       value="{{ $fieldValue('to', $period->end->toDateString()) }}">
            </label>
            <button type="submit" class="dashboard-button dashboard-button-primary">{{ __('admin_dashboard.apply_period') }}</button>
        </form>

        @if ($hasPeriodErrors)
            <div class="dashboard-period-errors" role="alert">
                <p class="mb-1">{{ __('admin_dashboard.check_period') }}</p>
                <ul class="mb-0">
                    @foreach (array_unique($errors->dashboardPeriod->all()) as $message)
                        <li>{{ $message }}</li>
                    @endforeach
                </ul>
            </div>
        @endif
    </details>
</div>

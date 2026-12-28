<?php

namespace App\Http\Requests;

use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AdminDashboardRequest extends FormRequest
{
    protected $redirectRoute = 'admin.dashboard';

    protected $errorBag = 'dashboardPeriod';

    public function authorize(): bool
    {
        return $this->user()?->can('viewBackofficeDashboard', User::class) ?? false;
    }

    public function rules(): array
    {
        $today = CarbonImmutable::today(config('libertas.timezone_display'));
        $pastDate = ['required', 'date_format:Y-m-d', 'after_or_equal:1900-01-01', 'before_or_equal:'.$today->toDateString()];

        return [
            'period' => ['sometimes', 'string', Rule::in(['month', 'year', 'day', 'range'])],
            'year' => ['exclude_unless:period,year', 'required', 'integer', 'between:1900,'.$today->year],
            'date' => ['exclude_unless:period,day', ...$pastDate],
            'from' => ['exclude_unless:period,range', ...$pastDate],
            'to' => ['exclude_unless:period,range', ...$pastDate, 'after_or_equal:from'],
        ];
    }

    public function messages(): array
    {
        return [
            'period.*' => __('admin_dashboard.invalid_period'),
            'year.*' => __('admin_dashboard.invalid_year'),
            'date.*' => __('admin_dashboard.invalid_date'),
            'from.*' => __('admin_dashboard.invalid_date'),
            'to.after_or_equal' => __('admin_dashboard.invalid_end_date'),
            'to.*' => __('admin_dashboard.invalid_date'),
        ];
    }
}

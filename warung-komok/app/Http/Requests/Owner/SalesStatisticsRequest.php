<?php

namespace App\Http\Requests\Owner;

use App\Models\Order;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class SalesStatisticsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Gate::allows('viewStatistics', Order::class);
    }

    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        return [
            'period' => ['bail', 'nullable', 'integer', Rule::in([7, 30])],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'period.integer' => 'Periode statistik hanya dapat bernilai 7 atau 30 hari.',
            'period.in' => 'Periode statistik hanya dapat bernilai 7 atau 30 hari.',
        ];
    }

    public function period(): int
    {
        return (int) ($this->validated('period') ?? 7);
    }

    protected function getRedirectUrl(): string
    {
        return route('owner.statistics.index');
    }
}

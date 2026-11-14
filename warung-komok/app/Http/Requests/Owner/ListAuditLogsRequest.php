<?php

namespace App\Http\Requests\Owner;

use App\AuditAction;
use App\Models\AuditLog;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class ListAuditLogsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Gate::allows('viewAny', AuditLog::class);
    }

    public function rules(): array
    {
        return [
            'actor' => ['bail', 'nullable', 'string', 'max:30'],
            'action' => ['bail', 'nullable', 'string', Rule::enum(AuditAction::class)],
            'from' => ['bail', 'nullable', 'date_format:Y-m-d', 'after_or_equal:1000-01-01', 'before_or_equal:9999-12-31'],
            'until' => ['bail', 'nullable', 'date_format:Y-m-d', 'after_or_equal:1000-01-01', 'before_or_equal:9999-12-31', ...($this->filled('from') ? ['after_or_equal:from'] : [])],
            'page' => ['bail', 'sometimes', 'integer', 'min:1'],
        ];
    }

    public function messages(): array
    {
        return [
            'actor.string' => 'Username pelaku harus berupa teks.',
            'actor.max' => 'Username pelaku maksimal 30 karakter.',
            'action.string' => 'Pilih aksi yang tersedia.',
            'action.enum' => 'Pilih aksi yang tersedia.',
            'from.date_format' => 'Tanggal awal harus berupa tanggal yang valid.',
            'until.date_format' => 'Tanggal akhir harus berupa tanggal yang valid.',
            'from.after_or_equal' => 'Tanggal awal minimal 1 Januari 1000.',
            'from.before_or_equal' => 'Tanggal awal maksimal 31 Desember 9999.',
            'until.after_or_equal' => 'Tanggal akhir harus sama dengan atau sesudah tanggal awal, minimal 1 Januari 1000.',
            'until.before_or_equal' => 'Tanggal akhir maksimal 31 Desember 9999.',
            'page.integer' => 'Nomor halaman tidak valid.',
            'page.min' => 'Nomor halaman minimal 1.',
        ];
    }

    protected function getRedirectUrl(): string
    {
        return route('owner.audit.index');
    }
}

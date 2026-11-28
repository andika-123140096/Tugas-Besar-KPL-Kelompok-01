@props(['status'])
@php
    $tone = match ($status) {
        App\OrderStatus::MenungguVerifikasi => 'bg-amber-50 text-amber-900',
        App\OrderStatus::Dibayar, App\OrderStatus::Selesai => 'bg-emerald-50 text-emerald-800',
        App\OrderStatus::Ditolak, App\OrderStatus::Dibatalkan => 'bg-brand-soft text-brand',
        App\OrderStatus::MenungguPembayaran, App\OrderStatus::Dikirim => 'bg-paper text-ink',
    };
@endphp
<span {{ $attributes->class(['inline-flex max-w-full items-center gap-1.5 rounded-md px-2 py-1 text-xs font-semibold leading-5', $tone]) }}>
    <span aria-hidden="true" class="size-1.5 shrink-0 rounded-full bg-current"></span>{{ $status->label() }}
</span>

<x-layouts.customer title="Detail pesanan">
    <x-page-header title="Detail pesanan" description="Periksa rincian barang, status verifikasi, dan bukti pembayaran pesanan kamu.">
        <x-slot:actions>
            <x-button :href="route('orders.index')" variant="secondary">Kembali ke pesanan</x-button>
        </x-slot:actions>
    </x-page-header>

    @if(session('status'))
        <x-alert class="mb-6" :title="session('status')" />
    @endif

    @if($errors->any())
        <x-alert class="mb-6" :error="true" title="Unggah bukti belum dapat diproses">
            <ul class="list-disc pl-5">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </x-alert>
    @endif

    @if($order->status === App\OrderStatus::Ditolak && $order->rejection_reason)
        <x-alert class="mb-6" :error="true" title="Pembayaran ditolak">
            Alasan: {{ $order->rejection_reason }}
        </x-alert>
    @endif

    <div class="grid items-start gap-8 lg:grid-cols-[minmax(0,1fr)_24rem]">
        <x-order-detail-sections :order="$order" />
        <x-payment-proof-panel :order="$order" :has-qris="$hasQris" :has-proof="$hasProof" />
    </div>
</x-layouts.customer>

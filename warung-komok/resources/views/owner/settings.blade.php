<x-layouts.workspace title="Pengaturan warung">
    <x-page-header title="Pengaturan warung" description="Ongkir dan QRIS baru berlaku untuk pesanan berikutnya." />

    @if(session('status'))<x-alert class="mb-6" :title="session('status')" />@endif

    <form method="POST" action="{{ route('owner.settings.update') }}" enctype="multipart/form-data" class="grid max-w-5xl items-start gap-4 lg:grid-cols-[minmax(0,1.55fr)_minmax(0,1fr)] lg:gap-6" data-store-settings>
        @csrf @method('PATCH')
        <div class="grid min-w-0 gap-4">
            <section aria-labelledby="shipping-heading" class="rounded-xl border border-line p-4 sm:p-5">
                <h2 id="shipping-heading" class="text-xl font-bold tracking-[-.04em]">Ongkos kirim tetap</h2>
                <x-field name="shipping_fee" label="Ongkir per pesanan" hint="Satu tarif untuk semua wilayah. Isi 0 untuk pengiriman gratis. Maksimal Rp4.294.967.295." class="mt-4">
                    <div class="relative">
                        <span class="pointer-events-none absolute top-2.5 left-3 text-muted" aria-hidden="true">Rp</span>
                        <x-input name="shipping_fee" type="number" :value="old('shipping_fee', $settings->shipping_fee)" :invalid="$errors->has('shipping_fee')" class="pl-11" min="0" max="4294967295" step="1" inputmode="numeric" aria-describedby="shipping_fee-hint shipping_fee-error" required />
                    </div>
                </x-field>
            </section>

            <section aria-labelledby="qris-heading" class="rounded-xl border border-line p-4 sm:p-5">
                <h2 id="qris-heading" class="text-xl font-bold tracking-[-.04em]">QRIS warung</h2>
                <x-field name="qris_image" label="{{ $hasQris ? 'Ganti gambar QRIS' : 'Unggah gambar QRIS' }}" hint="JPEG atau PNG, maksimal 2 MiB (2.097.152 byte) dan 2048 × 2048 piksel." class="mt-4">
                    <input id="qris_image" name="qris_image" type="file" accept="image/jpeg,image/png" @if($errors->has('qris_image')) aria-invalid="true" @endif aria-describedby="qris_image-hint qris_image-error qris-local-error qris-preview-status" class="block min-h-11 w-full min-w-0 rounded-lg border border-control bg-white p-2 text-sm text-muted file:mr-3 file:rounded-md file:border-0 file:bg-surface file:px-3 file:py-1.5 file:font-semibold file:text-ink" data-qris-upload>
                </x-field>
                <p id="qris-local-error" class="text-sm leading-6 text-brand not-empty:mt-2" role="alert" data-qris-error></p>
                <p class="mt-3 text-sm leading-6 text-muted">{{ $hasQris ? 'Biarkan kosong untuk tetap memakai gambar saat ini.' : 'Unggah QRIS agar pelanggan dapat melanjutkan checkout.' }}</p>
                @if($errors->has('qris_image'))<p class="mt-3 text-sm leading-6 text-muted">Pilih ulang gambar yang sesuai sebelum menyimpan.</p>@endif
            </section>
        </div>

        <section aria-labelledby="qris-preview-heading" class="min-w-0 rounded-xl border border-line bg-surface p-4 sm:p-5">
            <h2 id="qris-preview-heading" class="text-xl font-bold tracking-[-.04em]">Pratinjau QRIS</h2>
            <figure class="mt-4">
                <div class="grid min-h-36 place-items-center rounded-xl border border-dashed border-control bg-white p-4">
                    <img @if($hasQris) src="{{ route('owner.settings.qris') }}" @endif alt="Pratinjau QRIS pembayaran warung" class="max-h-80 w-full object-contain" @if(!$hasQris) hidden @endif data-qris-preview>
                    <p class="max-w-44 text-center text-sm leading-6 text-muted" @if($hasQris) hidden @endif data-qris-empty>Belum ada QRIS.<br>Pilih gambar untuk melihat pratinjau.</p>
                </div>
                <figcaption id="qris-preview-status" class="mt-3 text-sm leading-6 text-muted" aria-live="polite" data-qris-status>{{ $hasQris ? 'QRIS yang digunakan saat ini.' : 'Pratinjau gambar akan muncul di sini.' }}</figcaption>
            </figure>
            <p class="mt-2 text-sm leading-6 text-muted">Pastikan kode dan nama penerima terbaca.</p>
        </section>

        <div class="lg:col-span-2"><x-button type="submit">Simpan pengaturan</x-button></div>
    </form>
</x-layouts.workspace>

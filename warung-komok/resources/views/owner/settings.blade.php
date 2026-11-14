<x-layouts.workspace title="Pengaturan warung">
    <x-page-header title="Pengaturan warung" description="Atur ongkir dan QRIS untuk pesanan baru." />

    @if(session('status'))<x-alert class="mb-8" :title="session('status')" />@endif

    <form method="POST" action="{{ route('owner.settings.update') }}" enctype="multipart/form-data" class="max-w-4xl" data-store-settings>
        @csrf @method('PATCH')
        <section aria-labelledby="shipping-heading" class="grid gap-5 border-b border-line pb-7 lg:grid-cols-[220px_minmax(0,1fr)] lg:gap-8">
            <div><h2 id="shipping-heading" class="text-base font-semibold">Ongkir</h2>
            <p class="mt-2 max-w-xl text-sm leading-6 text-muted">Satu tarif untuk seluruh wilayah layanan. Isi 0 untuk pengiriman gratis.</p></div>
            <x-field name="shipping_fee" label="Ongkir per pesanan" hint="Rupiah bulat, maksimal Rp4.294.967.295." class="max-w-sm">
                <div class="relative">
                    <span class="pointer-events-none absolute top-2.5 left-3 text-muted" aria-hidden="true">Rp</span>
                    <x-input name="shipping_fee" type="number" :value="old('shipping_fee', $settings->shipping_fee)" :invalid="$errors->has('shipping_fee')" class="pl-11" min="0" max="4294967295" step="1" inputmode="numeric" aria-describedby="shipping_fee-hint shipping_fee-error" required />
                </div>
            </x-field>
        </section>

        <section aria-labelledby="qris-heading" class="grid gap-5 py-7 lg:grid-cols-[220px_minmax(0,1fr)] lg:gap-8">
            <div><h2 id="qris-heading" class="text-base font-semibold">QRIS pembayaran</h2>
            <p class="mt-2 max-w-xl text-sm leading-6 text-muted">Pastikan kode dan nama penerima terbaca. QRIS baru berlaku untuk pesanan berikutnya.</p></div>
            <div class="grid min-w-0 items-start gap-6 sm:grid-cols-[minmax(0,1fr)_200px] lg:grid-cols-1 xl:grid-cols-[minmax(0,1fr)_200px]">
                <div class="min-w-0">
                    <x-field name="qris_image" label="{{ $hasQris ? 'Ganti gambar QRIS' : 'Unggah gambar QRIS' }}" hint="JPEG atau PNG, maksimal 2 MiB (2.097.152 byte) dan 2048 × 2048 piksel.">
                        <input id="qris_image" name="qris_image" type="file" accept="image/jpeg,image/png" @if($errors->has('qris_image')) aria-invalid="true" @endif aria-describedby="qris_image-hint qris_image-error qris-local-error qris-preview-status" class="block min-h-11 w-full min-w-0 rounded-md border border-line bg-white p-2 text-sm text-muted file:mr-3 file:rounded-sm file:border-0 file:bg-surface file:px-3 file:py-1.5 file:font-medium file:text-ink" data-qris-upload>
                    </x-field>
                    <p id="qris-local-error" class="mt-2 text-sm leading-6 text-brand" role="alert" data-qris-error></p>
                    <p class="mt-4 text-sm leading-6 text-muted">{{ $hasQris ? 'Biarkan kosong untuk tetap memakai gambar saat ini.' : 'Unggah QRIS agar pelanggan dapat melanjutkan checkout.' }}</p>
                    @if($errors->has('qris_image'))<p class="mt-3 text-sm leading-6 text-muted">Pilih ulang gambar yang sesuai sebelum menyimpan.</p>@endif
                </div>
                <figure class="min-w-0">
                    <div class="flex min-h-52 items-center justify-center rounded-lg border border-line bg-surface p-4">
                        <img @if($hasQris) src="{{ route('owner.settings.qris') }}" @endif alt="Pratinjau QRIS pembayaran warung" class="max-h-80 w-full object-contain" @if(!$hasQris) hidden @endif data-qris-preview>
                        <p class="max-w-40 text-center text-sm leading-6 text-muted" @if($hasQris) hidden @endif data-qris-empty>Belum ada QRIS.<br>Pilih gambar untuk melihat pratinjau.</p>
                    </div>
                    <figcaption id="qris-preview-status" class="mt-3 text-sm leading-6 text-muted" aria-live="polite" data-qris-status>{{ $hasQris ? 'QRIS yang digunakan saat ini.' : 'Pratinjau gambar akan muncul di sini.' }}</figcaption>
                </figure>
            </div>
        </section>
        <div class="flex flex-wrap items-center gap-4 border-t border-line pt-6">
            <x-button type="submit">Simpan pengaturan</x-button>
            <p class="text-sm text-muted">Pesanan yang sudah dibuat tetap memakai pengaturan sebelumnya.</p>
        </div>
    </form>
</x-layouts.workspace>

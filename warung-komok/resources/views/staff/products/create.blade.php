<x-layouts.workspace title="Tambah produk">

    <x-page-header title="Tambah produk" description="Produk baru langsung tampil di katalog setelah disimpan." :back="route('staff.products.index')" />



    <form method="POST" action="{{ route('staff.products.store') }}" enctype="multipart/form-data" class="grid max-w-3xl gap-6">

        @csrf

        <section class="grid gap-4 rounded-xl border border-line p-4 sm:p-5">

            <x-field name="name" label="Nama produk" hint="Maksimal 150 karakter.">

                <x-input name="name" :value="old('name')" :invalid="$errors->has('name')" maxlength="150" required />

            </x-field>



            <x-field name="description" label="Deskripsi produk" hint="Jelaskan ukuran, kemasan, atau keterangan singkat produk.">

                <x-textarea name="description" :invalid="$errors->has('description')" maxlength="5000" required>{{ old('description') }}</x-textarea>

            </x-field>



            <div class="grid gap-4 sm:grid-cols-2">

                <x-field name="price" label="Harga satuan (Rp)" hint="Bilangan bulat mulai dari 0.">

                    <div class="relative">

                        <span class="pointer-events-none absolute top-2.5 left-3 text-muted" aria-hidden="true">Rp</span>

                        <x-input name="price" type="number" :value="old('price')" :invalid="$errors->has('price')" class="pl-11" min="0" max="4294967295" step="1" inputmode="numeric" required />

                    </div>

                </x-field>



                <x-field name="stock" label="Stok awal" hint="Jumlah unit tersedia.">

                    <x-input name="stock" type="number" :value="old('stock', 0)" :invalid="$errors->has('stock')" min="0" max="2147483647" step="1" inputmode="numeric" required />

                </x-field>

            </div>



            <x-field name="photo" label="Foto produk (opsional)" hint="JPEG atau PNG, maksimal 2 MiB dan 2048 × 2048 piksel.">

                <input id="photo" name="photo" type="file" accept="image/jpeg,image/png" @if($errors->has('photo')) aria-invalid="true" @endif class="block min-h-11 w-full min-w-0 rounded-lg border border-control bg-white p-2 text-sm text-muted file:mr-3 file:rounded-md file:border-0 file:bg-surface file:px-3 file:py-1.5 file:font-semibold file:text-ink">

            </x-field>

        </section>



        <div class="flex flex-wrap gap-3">

            <x-button type="submit">Simpan produk</x-button>

            <x-button variant="secondary" :href="route('staff.products.index')">Batal</x-button>

        </div>

    </form>

</x-layouts.workspace>


<x-layouts.workspace title="Ubah produk">

    <x-page-header title="Ubah produk" description="Perbarui informasi, harga, stok, atau foto produk." :back="route('staff.products.index')" />



    <form method="POST" action="{{ route('staff.products.update', $product) }}" enctype="multipart/form-data" class="grid max-w-3xl gap-6">

        @csrf @method('PUT')

        <section class="grid gap-4 rounded-xl border border-line p-4 sm:p-5">

            <x-field name="name" label="Nama produk" hint="Maksimal 150 karakter.">

                <x-input name="name" :value="old('name', $product->name)" :invalid="$errors->has('name')" maxlength="150" required />

            </x-field>



            <x-field name="description" label="Deskripsi produk">

                <x-textarea name="description" :invalid="$errors->has('description')" maxlength="5000" required>{{ old('description', $product->description) }}</x-textarea>

            </x-field>



            <div class="grid gap-4 sm:grid-cols-2">

                <x-field name="price" label="Harga satuan (Rp)" hint="Bilangan bulat mulai dari 0.">

                    <div class="relative">

                        <span class="pointer-events-none absolute top-2.5 left-3 text-muted" aria-hidden="true">Rp</span>

                        <x-input name="price" type="number" :value="old('price', $product->price)" :invalid="$errors->has('price')" class="pl-11" min="0" max="4294967295" step="1" inputmode="numeric" required />

                    </div>

                </x-field>



                <x-field name="stock" label="Stok tersedia" hint="Jumlah unit tersedia.">

                    <x-input name="stock" type="number" :value="old('stock', $product->stock)" :invalid="$errors->has('stock')" min="0" max="2147483647" step="1" inputmode="numeric" required />

                </x-field>

            </div>



            @if($hasPhoto)

                <div class="rounded-xl border border-line bg-paper p-3">

                    <p class="mb-2 text-xs font-semibold text-muted">Foto saat ini</p>

                    <img src="{{ route('products.photo', $product) }}" alt="{{ $product->name }}" class="max-h-44 rounded-lg border border-line object-contain bg-white">

                    <label class="mt-3 inline-flex items-center gap-2 text-sm text-ink">

                        <input type="checkbox" name="remove_photo" value="1" class="rounded border-control" @checked(old('remove_photo'))>

                        <span>Hapus foto produk saat disimpan</span>

                    </label>

                </div>

            @endif



            <x-field name="photo" label="{{ $hasPhoto ? 'Ganti foto produk (opsional)' : 'Unggah foto produk (opsional)' }}" hint="JPEG atau PNG, maksimal 2 MiB dan 2048 × 2048 piksel.">

                <input id="photo" name="photo" type="file" accept="image/jpeg,image/png" @if($errors->has('photo')) aria-invalid="true" @endif class="block min-h-11 w-full min-w-0 rounded-lg border border-control bg-white p-2 text-sm text-muted file:mr-3 file:rounded-md file:border-0 file:bg-surface file:px-3 file:py-1.5 file:font-semibold file:text-ink">

            </x-field>

        </section>



        <div class="flex flex-wrap gap-3">

            <x-button type="submit">Simpan perubahan</x-button>

            <x-button variant="secondary" :href="route('staff.products.index')">Batal</x-button>

        </div>

    </form>

</x-layouts.workspace>


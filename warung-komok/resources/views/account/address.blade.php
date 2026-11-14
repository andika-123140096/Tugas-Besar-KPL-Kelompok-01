@php
    $selectedVillage = old('village', $user->village);
    $selectedArea = is_string($selectedVillage) ? ($areas[$selectedVillage] ?? null) : null;
    $address = old('address', $user->address);
    $landmark = old('delivery_landmark', $user->delivery_landmark);
@endphp
<x-layouts.account title="Alamat pengiriman" description="Simpan alamat untuk pengantaran pesananmu.">
    <form method="POST" action="{{ route('account.address.update') }}" class="space-y-6">
        @csrf @method('PATCH')
        <x-field name="village" label="Desa/kelurahan" hint="Pastikan alamat berada di desa/kelurahan yang dipilih.">
            <x-select name="village" :invalid="$errors->has('village')" aria-describedby="village-hint village-error" data-service-area required>
                <option value="">Pilih desa/kelurahan</option>
                @foreach($areas as $name => $area)
                    <option value="{{ $name }}" data-district="{{ $area['district'] }}" data-regency="{{ $area['regency'] }}" @selected($selectedVillage === $name)>{{ $name }}</option>
                @endforeach
            </x-select>
        </x-field>
        <dl class="grid gap-5 rounded-lg border border-line px-5 py-5 text-sm sm:grid-cols-2" data-address-region aria-live="polite">
            <div><dt class="text-muted">Kecamatan</dt><dd class="mt-2 font-medium" data-address-district>{{ $selectedArea['district'] ?? 'Pilih desa/kelurahan dahulu' }}</dd></div>
            <div><dt class="text-muted">Kabupaten/kota</dt><dd class="mt-2 font-medium" data-address-regency>{{ $selectedArea['regency'] ?? 'Pilih desa/kelurahan dahulu' }}</dd></div>
            <div><dt class="text-muted">Provinsi</dt><dd class="mt-2 font-medium">{{ config('service_areas.province') }}</dd></div>
            <div><dt class="text-muted">Negara</dt><dd class="mt-2 font-medium">{{ config('service_areas.country') }}</dd></div>
        </dl>
        <x-field name="address" label="Alamat lengkap" hint="Isi jalan, gang, nomor rumah, RT/RW, dusun, atau perumahan agar mudah ditemukan.">
            <x-textarea name="address" :invalid="$errors->has('address')" aria-describedby="address-hint address-error" autocomplete="street-address" maxlength="255" required>{{ is_string($address) ? $address : '' }}</x-textarea>
        </x-field>
        <x-field name="delivery_landmark" label="Patokan (opsional)" hint="Misalnya: pagar merah di sebelah lapangan.">
            <x-textarea name="delivery_landmark" :invalid="$errors->has('delivery_landmark')" aria-describedby="delivery_landmark-hint delivery_landmark-error" maxlength="255" rows="2">{{ is_string($landmark) ? $landmark : '' }}</x-textarea>
        </x-field>
        <x-button type="submit">Simpan alamat</x-button>
    </form>
</x-layouts.account>

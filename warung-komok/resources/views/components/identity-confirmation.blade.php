<fieldset class="rounded-xl border border-line bg-surface px-4 pt-2 pb-4">
    <legend class="px-1 text-sm font-semibold">Konfirmasi penerima</legend>
    @foreach(['identity_confirmed' => 'Saya sudah memastikan identitas pemilik akun melalui komunikasi langsung.', 'phone_confirmed' => 'Saya sudah memastikan nomor telepon ini dimiliki penerima dan dapat dihubungi melalui WhatsApp pribadi.'] as $name => $label)
        <div class="mt-2">
            <label for="{{ $name }}" class="flex items-start gap-3 text-sm leading-6">
                <input type="checkbox" id="{{ $name }}" name="{{ $name }}" value="1" required class="mt-1 size-4 shrink-0 accent-brand" @if($errors->has($name)) aria-invalid="true" aria-describedby="{{ $name }}-error" @endif>
                <span>{{ $label }}</span>
            </label>
            @error($name)<p id="{{ $name }}-error" role="alert" class="mt-2 text-sm text-brand">{{ $message }}</p>@enderror
        </div>
    @endforeach
</fieldset>

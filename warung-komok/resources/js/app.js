document.addEventListener('click', (event) => {
    if (!(event.target instanceof Element)) return;
    const trigger = event.target.closest('[data-dialog-open]');
    if (!trigger) return;

    const dialog = document.getElementById(trigger.dataset.dialogOpen);
    if (dialog instanceof HTMLDialogElement && !dialog.open) {
        if (trigger.dataset.sessionRevokeUrl) {
            const form = dialog.querySelector('#revoke-session-form');
            const label = dialog.querySelector('[data-session-label-output]');
            if (form instanceof HTMLFormElement) form.action = trigger.dataset.sessionRevokeUrl;
            if (label) label.textContent = trigger.dataset.sessionLabel ?? '';
        }
        dialog.showModal();
    }
});

document.addEventListener('click', (event) => {
    if (event.target instanceof HTMLDialogElement && event.target.open) {
        const bounds = event.target.getBoundingClientRect();
        const outside = event.clientX < bounds.left || event.clientX > bounds.right
            || event.clientY < bounds.top || event.clientY > bounds.bottom;
        if (outside) event.target.close();
    }
});

document.addEventListener('change', (event) => {
    const select = event.target;
    if (!(select instanceof HTMLSelectElement) || !select.matches('[data-service-area]')) return;
    const option = select.selectedOptions[0];
    const form = select.closest('form');
    const district = form?.querySelector('[data-address-district]');
    const regency = form?.querySelector('[data-address-regency]');
    if (district) district.textContent = option?.dataset.district ?? 'Pilih desa/kelurahan dahulu';
    if (regency) regency.textContent = option?.dataset.regency ?? 'Pilih desa/kelurahan dahulu';
});

document.addEventListener('click', async (event) => {
    if (!(event.target instanceof Element) || !event.target.closest('[data-copy-recovery-link]')) return;
    const link = document.querySelector('[data-recovery-link]');
    const status = document.querySelector('[data-recovery-copy-status]');
    if (!(link instanceof HTMLTextAreaElement) || !link.value || !status) return;
    try {
        await navigator.clipboard.writeText(link.value);
        status.textContent = 'Link berhasil disalin. Kirim hanya ke nomor pemilik yang sudah dikonfirmasi.';
    } catch {
        link.focus(); link.select();
        status.textContent = 'Salin link yang dipilih secara manual.';
    }
});

window.addEventListener('pagehide', () => {
    const link = document.querySelector('[data-recovery-link]');
    if (!(link instanceof HTMLTextAreaElement)) return;
    link.value = ''; link.defaultValue = ''; link.textContent = '';
    const button = document.querySelector('[data-copy-recovery-link]');
    if (button instanceof HTMLButtonElement) button.disabled = true;
    const status = document.querySelector('[data-recovery-copy-status]');
    if (status) status.textContent = 'Link sudah ditutup. Buat link baru jika belum disalin.';
});

const qrisInput = document.querySelector('[data-qris-upload]');
if (qrisInput instanceof HTMLInputElement) {
    const preview = document.querySelector('[data-qris-preview]');
    const empty = document.querySelector('[data-qris-empty]');
    const status = document.querySelector('[data-qris-status]');
    const error = document.querySelector('[data-qris-error]');
    const savedSource = preview?.getAttribute('src') ?? '';
    const savedStatus = status?.textContent ?? '';
    let objectUrl;
    let attempt = 0;
    const releasePreview = () => {
        if (objectUrl) URL.revokeObjectURL(objectUrl);
        objectUrl = undefined;
    };
    qrisInput.addEventListener('change', () => {
        const currentAttempt = ++attempt;
        releasePreview();
        qrisInput.setCustomValidity('');
        qrisInput.removeAttribute('aria-invalid');
        if (error) error.textContent = '';
        if (preview instanceof HTMLImageElement) {
            if (savedSource) preview.src = savedSource;
            else preview.removeAttribute('src');
            preview.hidden = !savedSource;
        }
        if (empty instanceof HTMLElement) empty.hidden = !!savedSource;
        if (status) status.textContent = savedStatus;
        const file = qrisInput.files?.[0];
        if (!file) return;
        const reject = (message) => {
            qrisInput.setCustomValidity(message);
            qrisInput.setAttribute('aria-invalid', 'true');
            if (error) error.textContent = message;
            releasePreview();
        };
        if (!['image/jpeg', 'image/png'].includes(file.type) || file.size > 2097152) {
            reject('Pilih JPEG/PNG maksimal 2 MiB (2.097.152 byte).');
            return;
        }
        objectUrl = URL.createObjectURL(file);
        const candidateUrl = objectUrl;
        const image = new Image();
        image.onload = () => {
            if (currentAttempt !== attempt) return;
            if (image.naturalWidth > 2048 || image.naturalHeight > 2048) {
                reject('Dimensi gambar maksimal 2048 × 2048 piksel.');
                return;
            }
            if (preview instanceof HTMLImageElement) {
                preview.src = candidateUrl;
                preview.hidden = false;
            }
            if (empty instanceof HTMLElement) empty.hidden = true;
            if (status) status.textContent = 'Gambar baru dipilih. Simpan pengaturan untuk menggunakannya.';
        };
        image.onerror = () => {
            if (currentAttempt === attempt) reject('Gambar tidak dapat dibaca. Pilih file lain.');
        };
        image.src = candidateUrl;
    });
    window.addEventListener('pagehide', releasePreview);
}

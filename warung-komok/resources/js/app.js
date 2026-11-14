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

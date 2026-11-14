const desktopViewport = window.matchMedia('(min-width: 1024px)');
const workspace = document.querySelector('[data-workspace]');
const sidebarToggle = document.querySelector('[data-sidebar-toggle]');
const navigationDrawer = document.querySelector('[data-navigation-drawer]');
let navigationTrigger;

document.querySelectorAll('[data-navigation-open]').forEach((button) => { button.hidden = false; });

if (workspace && sidebarToggle instanceof HTMLButtonElement) {
    const setCollapsed = (collapsed) => {
        workspace.dataset.collapsed = String(collapsed);
        sidebarToggle.setAttribute('aria-expanded', String(!collapsed));
        sidebarToggle.setAttribute('aria-label', collapsed ? 'Perluas sidebar' : 'Ciutkan sidebar');
    };
    try {
        setCollapsed(localStorage.getItem('komok.sidebar.collapsed') === 'true');
    } catch {
        setCollapsed(false);
    }
    sidebarToggle.hidden = false;
    sidebarToggle.addEventListener('click', () => {
        const collapsed = workspace.dataset.collapsed !== 'true';
        setCollapsed(collapsed);
        try {
            localStorage.setItem('komok.sidebar.collapsed', String(collapsed));
        } catch {
            // Navigation remains usable when browser storage is unavailable.
        }
    });

    const tooltip = document.createElement('div');
    tooltip.id = 'navigation-tooltip';
    tooltip.role = 'tooltip';
    tooltip.hidden = true;
    tooltip.className = 'pointer-events-none fixed z-50 max-w-64 rounded-md bg-ink px-3 py-2 text-xs font-medium text-white shadow-lg';
    document.body.append(tooltip);
    let tooltipAnchor;
    const hideTooltip = () => {
        tooltip.hidden = true;
        tooltipAnchor?.removeAttribute('aria-describedby');
        tooltipAnchor = undefined;
    };
    document.querySelectorAll('[data-nav-tooltip]').forEach((link) => {
        const showTooltip = () => {
            if (!desktopViewport.matches || workspace.dataset.collapsed !== 'true') return;
            hideTooltip();
            tooltipAnchor = link;
            tooltip.textContent = link.dataset.navTooltip;
            tooltip.hidden = false;
            const bounds = link.getBoundingClientRect();
            tooltip.style.left = `${bounds.right + 12}px`;
            tooltip.style.top = `${Math.min(bounds.top + (bounds.height - tooltip.offsetHeight) / 2, innerHeight - tooltip.offsetHeight - 8)}px`;
            link.setAttribute('aria-describedby', tooltip.id);
        };
        link.addEventListener('mouseenter', showTooltip);
        link.addEventListener('focus', showTooltip);
        link.addEventListener('mouseleave', hideTooltip);
        link.addEventListener('blur', hideTooltip);
    });
    sidebarToggle.addEventListener('click', hideTooltip);
    window.addEventListener('resize', hideTooltip);
    document.addEventListener('scroll', hideTooltip, true);
    document.addEventListener('keydown', (event) => { if (event.key === 'Escape') hideTooltip(); });
}

if (navigationDrawer instanceof HTMLDialogElement) {
    navigationDrawer.addEventListener('close', () => {
        document.documentElement.classList.remove('overflow-hidden');
        navigationTrigger?.setAttribute('aria-expanded', 'false');
        const focusTarget = desktopViewport.matches
            ? sidebarToggle ?? document.querySelector('header nav a')
            : navigationTrigger;
        focusTarget?.focus({ preventScroll: true });
    });
    navigationDrawer.addEventListener('keydown', (event) => {
        if (event.key !== 'Tab') return;
        const controls = [...navigationDrawer.querySelectorAll('a[href], button:not(:disabled), [tabindex="0"]')]
            .filter((element) => element.getClientRects().length > 0);
        const first = controls[0];
        const last = controls.at(-1);
        if (event.shiftKey && document.activeElement === first) {
            event.preventDefault();
            last?.focus();
        } else if (!event.shiftKey && document.activeElement === last) {
            event.preventDefault();
            first?.focus();
        }
    });
    navigationDrawer.addEventListener('click', (event) => {
        if (event.target instanceof Element && event.target.closest('a[href]')) navigationDrawer.close();
    });
    desktopViewport.addEventListener('change', () => {
        if (desktopViewport.matches && navigationDrawer.open) navigationDrawer.close();
    });
    window.addEventListener('pagehide', () => { if (navigationDrawer.open) navigationDrawer.close(); });
}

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
        if (dialog === navigationDrawer) {
            navigationTrigger = trigger;
            trigger.setAttribute('aria-expanded', 'true');
            document.documentElement.classList.add('overflow-hidden');
        }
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

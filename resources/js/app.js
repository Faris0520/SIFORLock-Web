document.addEventListener('DOMContentLoaded', () => {
    const dialog = document.getElementById('confirm-delete-dialog');

    if (!(dialog instanceof HTMLDialogElement)) {
        return;
    }

    const titleEl = dialog.querySelector('[data-confirm-title]');
    const messageEl = dialog.querySelector('[data-confirm-message]');
    const confirmBtn = dialog.querySelector('[data-confirm-submit]');
    const cancelBtn = dialog.querySelector('[data-confirm-cancel]');

    let pendingForm = null;
    let triggerElement = null;

    const closeDialog = () => {
        if (dialog.open) {
            dialog.close();
        }
    };

    document.addEventListener('submit', (event) => {
        const form = event.target;

        if (!(form instanceof HTMLFormElement) || !form.hasAttribute('data-confirm-delete')) {
            return;
        }

        if (form.dataset.confirmed === 'true') {
            return;
        }

        event.preventDefault();
        pendingForm = form;
        triggerElement = document.activeElement instanceof HTMLElement ? document.activeElement : null;

        const itemLabel = form.dataset.confirmItem || 'item ini';

        if (titleEl) {
            titleEl.textContent = `Hapus kartu ${itemLabel}?`;
        }

        if (messageEl) {
            messageEl.textContent =
                form.dataset.confirmMessage ||
                'Akses pintu untuk kartu ini ikut dihapus dan tidak dapat dikembalikan.';
        }

        dialog.showModal();
        cancelBtn?.focus();
    });

    confirmBtn?.addEventListener('click', () => {
        if (!pendingForm) {
            closeDialog();
            return;
        }

        const formToSubmit = pendingForm;
        pendingForm = null;
        formToSubmit.dataset.confirmed = 'true';
        closeDialog();
        formToSubmit.requestSubmit();
    });

    cancelBtn?.addEventListener('click', () => {
        closeDialog();
    });

    dialog.addEventListener('click', (event) => {
        if (event.target === dialog) {
            closeDialog();
        }
    });

    dialog.addEventListener('close', () => {
        pendingForm = null;

        if (triggerElement && triggerElement.isConnected) {
            triggerElement.focus();
        }

        triggerElement = null;
    });
});

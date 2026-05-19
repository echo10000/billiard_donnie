(() => {
    const confirmModalElement = document.getElementById('appConfirmModal');
    const confirmMessage = document.getElementById('appConfirmMessage');
    const confirmButton = document.getElementById('appConfirmButton');
    const toastElement = document.getElementById('appToast');
    const toastBody = document.getElementById('appToastBody');

    function showToast(message, type = 'info') {
        if (!toastElement || !toastBody || !window.bootstrap) {
            return;
        }

        toastBody.textContent = message;
        toastElement.className = `toast align-items-center border-0 text-bg-${type}`;
        window.bootstrap.Toast.getOrCreateInstance(toastElement, { delay: 4200 }).show();
    }

    function confirmAction(message = 'Continue with this action?') {
        if (!confirmModalElement || !confirmMessage || !confirmButton || !window.bootstrap) {
            return Promise.resolve(window.confirm(message));
        }

        confirmMessage.textContent = message;

        return new Promise((resolve) => {
            const modal = window.bootstrap.Modal.getOrCreateInstance(confirmModalElement);
            let settled = false;

            const cleanup = () => {
                confirmButton.removeEventListener('click', onConfirm);
                confirmModalElement.removeEventListener('hidden.bs.modal', onHidden);
            };

            const onConfirm = () => {
                settled = true;
                cleanup();
                modal.hide();
                resolve(true);
            };

            const onHidden = () => {
                cleanup();
                if (!settled) {
                    resolve(false);
                }
            };

            confirmButton.addEventListener('click', onConfirm, { once: true });
            confirmModalElement.addEventListener('hidden.bs.modal', onHidden, { once: true });
            modal.show();
        });
    }

    document.addEventListener('submit', async (event) => {
        const form = event.target;
        if (!(form instanceof HTMLFormElement) || !form.dataset.confirm || form.dataset.confirmed === 'true') {
            return;
        }

        event.preventDefault();
        event.stopPropagation();

        const accepted = await confirmAction(form.dataset.confirm);
        if (!accepted) {
            return;
        }

        form.dataset.confirmed = 'true';
        form.requestSubmit();
    });

    window.BilliardTms = {
        confirm: confirmAction,
        notify: showToast
    };
})();

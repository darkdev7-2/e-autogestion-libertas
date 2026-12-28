(() => {
    const dialog = document.getElementById('admin-edit-dialog');
    const modal = new bootstrap.Modal(dialog);
    const title = dialog.querySelector('.modal-title');
    const loading = dialog.querySelector('[data-edit-loading]');
    const error = dialog.querySelector('[data-edit-error]');
    const content = dialog.querySelector('[data-edit-content]');
    const fallback = dialog.querySelector('[data-edit-fallback]');
    const save = dialog.querySelector('[data-edit-save]');
    let trigger;
    let load;
    let saving = false;
    let shown = false;

    function focusForm() {
        if (shown) {
            content.querySelector('input:not([type="hidden"]), select, textarea')?.focus();
        }
    }

    function showError(message, errors = {}) {
        error.textContent = message;
        const messages = Object.values(errors).flat();
        if (messages.length) {
            const list = document.createElement('ul');
            list.className = 'mb-0 mt-2';
            for (const message of messages) {
                const item = document.createElement('li');
                item.textContent = message;
                list.append(item);
            }
            error.append(list);
        }
        error.hidden = false;
        error.focus();
    }

    dialog.addEventListener('shown.bs.modal', () => {
        shown = true;
        if (error.hidden) focusForm();
        else error.focus();
    });
    dialog.addEventListener('hide.bs.modal', event => {
        if (saving) event.preventDefault();
        else load?.abort();
    });
    dialog.addEventListener('hidden.bs.modal', () => {
        shown = false;
        trigger?.focus();
        trigger = null;
        content.replaceChildren();
    });

    document.addEventListener('click', async event => {
        const link = event.target.closest('a[data-admin-edit]');
        if (!link || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
        if (link.origin !== window.location.origin) return;
        event.preventDefault();
        if (trigger) return;

        trigger = link;
        const request = new AbortController();
        load = request;
        title.textContent = link.getAttribute('aria-label') || link.title || link.textContent.trim();
        loading.hidden = false;
        error.hidden = true;
        fallback.hidden = true;
        fallback.href = link.href;
        save.disabled = true;
        modal.show(link);

        try {
            const response = await fetch(link.href, { signal: request.signal, cache: 'no-store' });
            if (!response.ok || response.redirected) throw new Error();
            const page = new DOMParser().parseFromString(await response.text(), 'text/html');
            if (request.signal.aborted) return;
            const source = page.querySelector('form[data-admin-edit-form]');
            if (!source || new URL(source.getAttribute('action'), link.href).origin !== link.origin) throw new Error();

            title.textContent = page.querySelector('.admin-page-heading h1').textContent.trim();
            const form = document.importNode(source, true);
            // Keep the form's Alpine state while leaving the full-page preview out of the dialog.
            const state = source.closest('[x-data]');
            for (const name of ['x-data', 'x-init']) {
                if (state?.hasAttribute(name)) form.setAttribute(name, state.getAttribute(name));
            }
            const ids = new Map();
            for (const element of form.querySelectorAll('[id]')) {
                ids.set(element.id, 'admin-edit-' + element.id);
                element.id = ids.get(element.id);
            }
            for (const attribute of ['for', 'aria-labelledby', 'aria-describedby']) {
                for (const element of form.querySelectorAll('[' + attribute + ']')) {
                    const references = element.getAttribute(attribute).trim().split(/\s+/);
                    element.setAttribute(attribute, references.map(id => ids.get(id) ?? id).join(' '));
                }
            }
            form.id = 'admin-edit-form';
            form.classList.remove('card', 'content-card');
            form.querySelector('.card-footer')?.remove();
            content.replaceChildren(form);
            save.disabled = false;
            focusForm();
        } catch {
            if (request.signal.aborted) return;
            showError(dialog.dataset.loadError);
            fallback.hidden = false;
        } finally {
            if (!request.signal.aborted) loading.hidden = true;
        }
    });

    dialog.addEventListener('submit', async event => {
        const form = event.target;
        if (form.id !== 'admin-edit-form') return;
        event.preventDefault();
        if (saving) return;

        saving = true;
        save.disabled = true;
        error.hidden = true;
        for (const field of form.querySelectorAll('.is-invalid')) {
            field.classList.remove('is-invalid');
            field.removeAttribute('aria-invalid');
        }

        try {
            const response = await fetch(form.action, {
                method: 'POST',
                headers: { Accept: 'application/json', 'X-Admin-Edit': '1' },
                body: new FormData(form),
            });
            if (response.status === 204) {
                window.location.reload();
                return;
            }
            if (response.status !== 422) throw new Error();

            const { errors = {} } = await response.json();
            for (const field of form.elements) {
                if (field.type === 'hidden' || !Object.hasOwn(errors, field.name)) continue;
                field.classList.add('is-invalid');
                field.setAttribute('aria-invalid', 'true');
            }
            showError(dialog.dataset.validationMessage, errors);
        } catch {
            showError(dialog.dataset.saveError);
        }
        saving = false;
        save.disabled = false;
    });
})();

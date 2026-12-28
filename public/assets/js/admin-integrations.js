document.querySelectorAll('[data-copy-webhook]').forEach(button => {
    button.classList.remove('d-none');
    const input = button.previousElementSibling;
    const status = button.closest('.integration-copy').nextElementSibling;

    button.addEventListener('click', async () => {
        try {
            await navigator.clipboard.writeText(input.value);
            status.textContent = button.dataset.copied;
        } catch {
            input.select();
            status.textContent = button.dataset.select;
        }
    });
});

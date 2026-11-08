/**
 * Brazilian date mask (dd/mm/aaaa, or dd/mm/aaaa hh:mm) for any input with [data-date-mask].
 * Uses event delegation, so it also works on pages loaded through wire:navigate.
 */
document.addEventListener('input', (event) => {
    const input = event.target;

    if (!(input instanceof HTMLInputElement) || !input.matches('[data-date-mask]')) {
        return;
    }

    const withTime = input.dataset.dateMask === 'datetime';
    const digits = input.value.replace(/\D/g, '').slice(0, withTime ? 12 : 8);
    const parts = [digits.slice(0, 2), digits.slice(2, 4), digits.slice(4, 8)].filter(Boolean);
    let masked = parts.join('/');

    if (withTime && digits.length > 8) {
        masked += ` ${digits.slice(8, 10)}`;

        if (digits.length > 10) {
            masked += `:${digits.slice(10, 12)}`;
        }
    }

    input.value = masked;
});

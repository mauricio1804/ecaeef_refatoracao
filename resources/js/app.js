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

/**
 * CPF mask (000.000.000-00) for any input with [data-cpf-mask].
 * Only visual: the server strips everything but digits before saving.
 */
document.addEventListener('input', (event) => {
    const input = event.target;

    if (!(input instanceof HTMLInputElement) || !input.matches('[data-cpf-mask]')) {
        return;
    }

    const digits = input.value.replace(/\D/g, '').slice(0, 11);

    input.value = digits
        .replace(/^(\d{3})(\d)/, '$1.$2')
        .replace(/^(\d{3})\.(\d{3})(\d)/, '$1.$2.$3')
        .replace(/\.(\d{3})(\d{1,2})$/, '.$1-$2');
});

/**
 * Brazilian phone mask for any input with [data-phone-mask]:
 * (00) 0000-0000 for landlines and (00) 00000-0000 for mobiles (11 digits).
 */
document.addEventListener('input', (event) => {
    const input = event.target;

    if (!(input instanceof HTMLInputElement) || !input.matches('[data-phone-mask]')) {
        return;
    }

    const digits = input.value.replace(/\D/g, '').slice(0, 11);
    const split = digits.length === 11 ? 7 : 6;

    if (digits.length <= 2) {
        input.value = digits.length ? `(${digits}` : '';
    } else if (digits.length <= split) {
        input.value = `(${digits.slice(0, 2)}) ${digits.slice(2)}`;
    } else {
        input.value = `(${digits.slice(0, 2)}) ${digits.slice(2, split)}-${digits.slice(split)}`;
    }
});

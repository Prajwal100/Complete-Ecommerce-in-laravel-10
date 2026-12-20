/*
 * Shared by the storefront and the admin panel.
 *
 * Links with data-method="post" or "delete" (sign out, remove from cart, ...)
 * are sent as a form with the CSRF token, so they never change data on a GET.
 * Links and forms with data-confirm="..." ask before going ahead.
 */
document.addEventListener('click', (event) => {
    const link = event.target.closest('a[data-method]');
    if (!link) {
        return;
    }

    const method = link.dataset.method.toUpperCase();
    if (!['POST', 'PUT', 'PATCH', 'DELETE'].includes(method)) {
        return;
    }

    event.preventDefault();
    if (link.dataset.confirm && !window.confirm(link.dataset.confirm)) {
        return;
    }

    const token = document.querySelector('meta[name="csrf-token"]')?.content ?? '';
    const form = document.createElement('form');
    form.method = 'POST';
    form.action = link.href;
    form.innerHTML =
        `<input type="hidden" name="_token" value="${token}">` +
        (method === 'POST' ? '' : `<input type="hidden" name="_method" value="${method}">`);
    document.body.appendChild(form);
    form.submit();
});

document.addEventListener('submit', (event) => {
    const form = event.target;
    if (form instanceof HTMLFormElement && form.dataset.confirm && !window.confirm(form.dataset.confirm)) {
        event.preventDefault();
    }
});

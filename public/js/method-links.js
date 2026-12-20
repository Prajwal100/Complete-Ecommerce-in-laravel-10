/*
 * Links that change something (remove from cart, log out, clear cache)
 * are sent as POST/DELETE forms with the CSRF token instead of a plain GET,
 * so another site can't trigger them with an image or link.
 * Usage: <a href="/cart-delete/5" data-method="delete">Remove</a>
 */
document.addEventListener('click', function (event) {
    var link = event.target.closest('a[data-method]');
    if (!link) return;
    event.preventDefault();
    var method = (link.getAttribute('data-method') || 'post').toUpperCase();
    var token = document.querySelector('meta[name="csrf-token"]');
    var form = document.createElement('form');
    form.method = 'POST';
    form.action = link.href;
    form.style.display = 'none';
    form.innerHTML =
        '<input type="hidden" name="_token" value="' + (token ? token.content : '') + '">' +
        (method !== 'POST' ? '<input type="hidden" name="_method" value="' + method + '">' : '');
    document.body.appendChild(form);
    form.submit();
});

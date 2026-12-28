// The confirmation window before deleting or blocking. The button that opens it says what it is about.
const dialog = document.querySelector('#confirm');

dialog?.addEventListener('show.bs.modal', (event) => {
    const { action, title, text, button, method = 'DELETE' } = event.relatedTarget.dataset;
    dialog.querySelector('form').action = action;
    dialog.querySelector('[name=_method]').value = method;
    dialog.querySelector('.modal-title').textContent = title;
    dialog.querySelector('.modal-body').textContent = text;
    dialog.querySelector('[type=submit]').textContent = button;
});

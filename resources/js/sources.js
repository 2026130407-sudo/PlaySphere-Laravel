// Adds and removes source rows in the article form.
const list = document.querySelector('#sources');

if (list) {
    const template = document.querySelector('#source-row');
    const addButton = document.querySelector('#add-source');
    const max = Number(list.dataset.max);
    let next = list.children.length;

    const refresh = () => {
        [...list.children].forEach((row, i) => {
            row.querySelector('legend').textContent = `Source ${i + 1}`;
            row.querySelector('button').setAttribute('aria-label', `Remove source ${i + 1}`);
        });
        addButton.disabled = list.children.length >= max;
    };

    addButton.addEventListener('click', () => {
        list.insertAdjacentHTML('beforeend', template.innerHTML.replaceAll('__i__', next++));
        refresh();
        list.lastElementChild.querySelector('input').focus();
    });

    list.addEventListener('click', (event) => {
        if (event.target.closest('button')) {
            event.target.closest('fieldset').remove();
            refresh();
            addButton.focus();
        }
    });
}

// Game Management: the source of a new game, choosing a ZIP file, the progress of an upload, and the preview.
const size = (bytes) => (bytes < 1048576 ? `${Math.max(1, Math.round(bytes / 1024))} KB` : `${(bytes / 1048576).toFixed(1)} MB`);

document.querySelectorAll('[data-game-form]').forEach((form) => {
    const $ = (selector) => form.querySelector(selector);
    const file = $('#package');
    const progress = $('[data-progress]');
    const problem = $('[data-form-error]') ?? document.querySelector('[data-form-error]');

    // only the fields of the chosen source are shown and sent
    const showSource = () => {
        const source = $('[name=source]:checked')?.value;
        if (source) {
            const parts = [...form.querySelectorAll('[data-source]')];
            parts.forEach((part) => { part.hidden = !part.dataset.source.split(' ').includes(source); });
            form.querySelectorAll('#package, #external_url, #embed_title').forEach((field) => { field.disabled = !!field.closest('[data-source][hidden]'); });
        }
    };
    form.querySelectorAll('[name=source]').forEach((radio) => radio.addEventListener('change', showSource));
    showSource();

    if (!file) return;

    const drop = $('[data-drop]');
    const chosen = $('[data-chosen]');
    const fileError = $('[data-error-for=package]');
    const check = () => {
        const zip = file.files[0];
        chosen.hidden = !zip;
        chosen.textContent = zip ? `${zip.name}, ${size(zip.size)}` : '';
        const wrong = !zip ? '' : !/\.zip$/i.test(zip.name) ? 'Choose a file that ends with .zip.' : zip.size > Number(file.dataset.max) ? `This file is larger than ${size(Number(file.dataset.max))}.` : '';
        fileError.textContent = wrong;
        file.classList.toggle('is-invalid', wrong !== '');
        return wrong === '';
    };
    file.addEventListener('change', check);
    ['dragover', 'dragleave', 'drop'].forEach((name) => drop.addEventListener(name, (event) => {
        event.preventDefault();
        drop.classList.toggle('game-drop-over', name === 'dragover');
        if (name === 'drop' && event.dataTransfer.files.length === 1) {
            file.files = event.dataTransfer.files;
            check();
        } else if (name === 'drop') {
            fileError.textContent = 'Drop exactly one ZIP file.';
        }
    }));

    const showErrors = (errors) => {
        form.querySelectorAll('.is-invalid').forEach((field) => field.classList.remove('is-invalid'));
        form.querySelectorAll('[data-made-here]').forEach((text) => text.remove());
        form.querySelectorAll('[data-error-for]').forEach((text) => { text.textContent = ''; });
        Object.entries(errors).forEach(([name, [message]]) => {
            const field = form.querySelector(`#${CSS.escape(name)}`);
            field?.classList.add('is-invalid');
            let place = form.querySelector(`[data-error-for="${CSS.escape(name)}"]`);
            if (!place && field) {
                place = Object.assign(document.createElement('div'), { className: 'invalid-feedback' });
                place.dataset.madeHere = '';
                field.after(place);
            }
            if (place) place.textContent = message;
        });
        form.querySelector('.is-invalid')?.focus();
    };

    form.addEventListener('submit', (event) => {
        if (file.disabled || !file.files.length) return; // nothing to upload: the ordinary way
        event.preventDefault();
        if (!check()) { file.focus(); return; }

        const bar = progress.querySelector('.progress');
        const state = $('[data-state]');
        const buttons = form.querySelectorAll('[type=submit]');
        const busy = (on) => { buttons.forEach((button) => { button.disabled = on; }); progress.hidden = !on; form.setAttribute('aria-busy', on); };
        const fail = (message, errors = {}) => {
            busy(false);
            showErrors(errors);
            problem.textContent = message;
            problem.hidden = false;
            problem.scrollIntoView({ block: 'center' });
        };
        const request = new XMLHttpRequest();
        request.open('POST', form.action);
        request.responseType = 'json';
        request.setRequestHeader('Accept', 'application/json');
        request.upload.onprogress = (e) => {
            const percent = e.lengthComputable ? Math.floor((e.loaded / e.total) * 100) : 0;
            bar.setAttribute('aria-valuenow', percent);
            bar.firstElementChild.style.width = `${percent}%`;
            state.textContent = percent < 100 ? `Uploading: ${percent} %` : 'The file has arrived. PlaySphere is checking it now; this can take a moment…';
        };
        request.onload = () => {
            const answer = request.response;
            if (request.status === 200 && answer?.redirect) {
                state.textContent = 'Checked. Opening the page of the game…';
                // the same page with another #part would not load again
                const target = new URL(answer.redirect, location.href);
                location.assign(target);
                if (target.pathname === location.pathname) location.reload();
            } else if (request.status === 422) fail('Nothing was saved. Please correct the marked fields.', answer?.errors ?? {});
            else if (request.status === 413) fail('The file is too large for this server.');
            else if (request.status === 401 || request.status === 419) fail('Your login has ended. Log in again and repeat the upload.');
            else fail(request.status === 409 && answer?.message ? answer.message : 'The upload did not work. Please try again.');
        };
        request.onerror = () => fail('The connection was lost, so the upload is not complete. Please try again.');
        problem.hidden = true;
        busy(true);
        state.textContent = 'Uploading: 0 %';
        request.send(new FormData(form));
    });
});

const frame = document.querySelector('[data-game-frame]');

if (frame) {
    const state = document.querySelector('[data-frame-state]');
    const own = frame.dataset.gameFrame === 'own';
    let started = false;
    const say = (text) => { state.textContent = text; };
    // an uploaded game may write any message, so only these two fixed words are read and nothing is done with them
    addEventListener('message', (event) => {
        if (event.source !== frame.contentWindow || event.data?.psframe !== 1) return;
        if (event.data.type === 'error') say('The game reported a problem. Check whether it works before you publish it.');
        else if (event.data.type === 'ready' && !started) say('The page of the game was loaded. Check that the game really works.');
        started = true;
    });
    const watch = () => {
        started = false;
        say('Loading the game…');
        setTimeout(() => { if (!started && own) say('The game has not started. Check the ZIP file.'); }, 15000);
    };
    frame.addEventListener('load', () => { if (!own) say('The website has answered. Check that the game is visible in the frame.'); frame.focus(); });
    document.querySelector('[data-frame-restart]').addEventListener('click', () => { watch(); frame.src = frame.getAttribute('src'); });
    watch();
}

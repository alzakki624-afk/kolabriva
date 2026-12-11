export const service = window.Kolabriva;
export const content = document.getElementById('admin-content');
export const key = (value) => encodeURIComponent(String(value));
export const request = (path, options) => service.api('/api/admin/' + path, options);
export const params = new URLSearchParams(location.search);
export const states = { draft: 'Draf', published: 'Terbit', hidden: 'Disembunyikan' };

export function el(tag, attributes = {}, ...children) {
    const node = document.createElement(tag);
    for (const [name, value] of Object.entries(attributes)) {
        if (value == null || value === false) continue;
        if (name === 'class') node.className = value;
        else node.setAttribute(name, value === true ? '' : String(value));
    }
    for (const child of children.flat()) if (child != null && child !== false) node.append(child);
    return node;
}
export function button(text, action, style = 'ad-btn') {
    const control = el('button', { type: 'button', class: style }, text);
    control.addEventListener('click', () => {
        Promise.resolve()
            .then(() => action(control))
            .catch((failure) => service.toast(failure.message));
    });
    return control;
}
export function localUrl(changes) {
    const url = new URL(location.href);
    for (const [name, value] of Object.entries(changes)) {
        if (value == null || value === '') url.searchParams.delete(name);
        else url.searchParams.set(name, value);
    }
    url.searchParams.delete('buat');
    return url.pathname + url.search;
}
export function row(title, subtitle, actions = [], status) {
    const info = el(
        'div',
        { class: 'ad-row-info' },
        el('strong', {}, String(title)),
        subtitle ? el('small', {}, subtitle) : null
    );
    return el(
        'li',
        { class: 'ad-row' },
        info,
        status ? el('span', { class: 'ad-state', 'data-state': status }, states[status] || status) : null,
        actions.length ? el('div', { class: 'ad-tools' }, actions) : null
    );
}
export const list = (items, empty) =>
    items.length ? el('ul', { class: 'ad-results' }, items) : el('p', { class: 'ad-empty' }, empty);
export function moreActions(title, actions) {
    const summary = el(
        'summary',
        { class: 'ad-link', 'aria-label': 'Opsi lainnya untuk ' + title },
        'Opsi lainnya'
    );
    const details = el(
        'details',
        { class: 'ad-more', name: 'admin-row-menu' },
        summary,
        el('div', { class: 'ad-more-list' }, actions)
    );
    details.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && details.open) {
            details.open = false;
            summary.focus();
            event.stopPropagation();
        }
    });
    return details;
}
export function formatDate(value) {
    const date = new Date(value);
    return Number.isNaN(date.getTime())
        ? ''
        : new Intl.DateTimeFormat('id-ID', { dateStyle: 'medium', timeStyle: 'short' }).format(date);
}
export function showFailure(error, retry) {
    if (error.status === 401) {
        location.replace('/login');
        return;
    }
    const panel = el(
        'section',
        { class: 'ad-panel' },
        el('h2', {}, 'Halaman belum dapat dimuat'),
        el('p', { class: 'ad-empty', role: 'alert' }, error.message)
    );
    if (retry && error.status !== 403) panel.append(button('Coba lagi', retry));
    content.replaceChildren(panel);
}
export function directory({
    heading,
    placeholder,
    page,
    entries,
    empty,
    create,
    createLabel,
    intro,
    search = true,
}) {
    const panel = el('section', { class: 'ad-panel' });
    const head = el('div', { class: 'ad-panel-head' }, el('h2', {}, heading));
    if (create) head.append(button(createLabel, create, 'ad-btn primary'));
    panel.append(head);
    if (intro) panel.append(el('p', { class: 'ad-empty' }, intro));
    if (search) {
        const form = el('form', { role: 'search' });
        const input = el('input', {
            name: 'q',
            type: 'search',
            maxlength: 100,
            value: params.get('q') || '',
            placeholder,
        });
        form.append(
            el('label', {}, 'Pencarian', input),
            el('button', { class: 'ad-btn', type: 'submit' }, 'Cari')
        );
        form.onsubmit = (event) => {
            event.preventDefault();
            location.assign(localUrl({ q: input.value.trim(), page: null }));
        };
        if (params.get('q'))
            form.append(
                el('a', { class: 'ad-link', href: localUrl({ q: null, page: null }) }, 'Hapus pencarian')
            );
        panel.append(el('div', { class: 'ad-toolbar' }, form));
    }
    panel.append(list(entries, params.get('q') ? 'Tidak ada hasil yang cocok dengan pencarian ini.' : empty));
    if (page.last_page > 1) {
        const nav = el('nav', { class: 'ad-page-controls', 'aria-label': 'Halaman hasil' });
        if (page.current_page > 1)
            nav.append(
                el('a', { class: 'ad-btn', href: localUrl({ page: page.current_page - 1 }) }, 'Sebelumnya')
            );
        nav.append(el('span', { class: 'ad-meta' }, String(page.current_page) + ' dari ' + page.last_page));
        if (page.current_page < page.last_page)
            nav.append(
                el('a', { class: 'ad-btn', href: localUrl({ page: page.current_page + 1 }) }, 'Berikutnya')
            );
        panel.append(nav);
    }
    return panel;
}
export function queryString() {
    const query = new URLSearchParams({
        page: String(Math.max(1, Number.parseInt(params.get('page') || '1', 10) || 1)),
    });
    if (params.get('q')) query.set('q', params.get('q').slice(0, 100));
    return '?' + query;
}
export function field(spec, value) {
    const { key: name, label, type = 'text', required = false } = spec;
    const attrs = {
        name,
        required,
        maxlength: spec.maxlength,
        min: spec.min,
        max: spec.max,
        step: spec.step,
        readonly: spec.readonly,
    };
    let input;
    if (type === 'select') {
        input = el('select', { name, required, disabled: spec.readonly });
        if (!required) input.add(new Option('Pilih…', ''));
        for (const option of spec.options || []) {
            const item = typeof option === 'object' ? option : { value: option, label: option };
            input.add(new Option(String(item.label), String(item.value)));
        }
        if (value != null) input.value = String(value);
    } else if (type === 'textarea') {
        input = el('textarea', attrs);
        input.value = value ?? '';
    } else {
        input = el('input', { ...attrs, type, autocomplete: type === 'password' ? 'new-password' : null });
        if (type === 'checkbox') {
            input.checked = Boolean(value);
            input.required = false;
        } else if (type === 'date') input.value = String(value || '').slice(0, 10);
        else input.value = value ?? '';
    }
    const node =
        type === 'checkbox'
            ? el('label', { class: 'ad-check' }, input, label)
            : el('label', {}, label, input);
    return { node, input };
}
export function values(form, specs) {
    const data = {};
    for (const spec of specs) {
        const input = form.elements.namedItem(spec.key);
        if (!input || input.disabled || spec.readonly) continue;
        if (spec.type === 'checkbox') data[spec.key] = input.checked;
        else if (spec.type === 'number') data[spec.key] = input.value === '' ? null : input.valueAsNumber;
        else if (spec.type === 'password') {
            if (input.value) data[spec.key] = input.value;
        } else data[spec.key] = input.value.trim();
    }
    return data;
}
export function editor({ title, trigger, submit, build, save, done }) {
    const parent = el('div', { class: 'ad-dialog' });
    const form = el('form');
    const alert = el('div', { class: 'ad-alert', role: 'alert', id: 'ad-editor-errors', tabindex: -1 });
    const fields = el('div', { class: 'ad-fields' });
    const target = el('button', { type: 'submit', class: 'primary' }, submit);
    const cancel = button('Batal', service.closeDialog);
    form.append(fields, alert, el('div', { class: 'ad-dialog-actions' }, cancel, target));
    parent.append(form);
    build(fields, form);
    const modal = service.dialog(title, parent, trigger);
    form.onsubmit = async (event) => {
        event.preventDefault();
        if (form.getAttribute('aria-busy') === 'true') return;
        alert.textContent = '';
        for (const control of fields.querySelectorAll('[aria-invalid=true]')) {
            control.removeAttribute('aria-invalid');
            control.removeAttribute('aria-errormessage');
        }
        const close = modal.querySelector('.dialog-close');
        form.setAttribute('aria-busy', 'true');
        fields.inert = true;
        target.disabled = cancel.disabled = close.disabled = true;
        target.textContent = 'Memproses…';
        let firstInvalid;
        let result,
            success = false;
        try {
            result = await save(form);
            success = true;
        } catch (error) {
            alert.textContent =
                Object.values(error.errors || {})
                    .flat()
                    .join(' ') || error.message;
            for (const name of Object.keys(error.errors || {})) {
                const recordName = name.startsWith('values.') ? 'value_' + name.slice(7) : name;
                const control = form.elements.namedItem(recordName);
                if (!(control instanceof HTMLElement) || !control.matches('input:not([type=hidden]),textarea,select')) continue;
                control.setAttribute('aria-invalid', 'true');
                control.setAttribute('aria-errormessage', alert.id);
                firstInvalid ||= control;
            }
            if (error.status === 401) location.replace('/login');
        } finally {
            fields.inert = false;
            target.disabled = cancel.disabled = close.disabled = false;
            target.textContent = submit;
            form.removeAttribute('aria-busy');
        }
        if (!success) {
            (firstInvalid || alert).focus();
            return;
        }
        service.closeDialog();
        try {
            await done?.(result);
        } catch (error) {
            service.toast(error.message);
        }
    };
}
export function confirmAction({ title, note, trigger, label, perform, done }) {
    editor({
        title,
        trigger,
        submit: label,
        build: (fields) => fields.append(el('p', {}, note)),
        save: perform,
        done,
    });
}

import { attachDraft } from './project-lifecycle.js';
import { service, key, field, area, select, csv, formDialog, projectHref, lists } from './ui.js';

export function createProject(trigger, draft = '', previous = null) {
    const form = formDialog(
        previous ? 'Sunting draf proyek' : 'Buat proyek',
        `<fieldset><legend>Tentang proyek</legend>${field('Nama proyek', 'title', 'required minlength="8" maxlength="180"')}${area('Ringkasan', 'summary', 'required minlength="20" maxlength="500" placeholder="Tujuan dan hasil yang ingin dicapai (minimal 20 karakter)"')}${area('Rincian proyek', 'description', 'required minlength="40" maxlength="10000" placeholder="Jelaskan hasil yang diharapkan, ruang lingkup, perkiraan durasi, dan syarat kandidat (minimal 40 karakter)"', draft.slice(0, 10000))}<div class="wk-pair">${select('Kategori', 'category', lists.categories)}${select('Jenis', 'project_type', lists.types)}</div></fieldset><fieldset><legend>Tim dan pelaksanaan</legend>${field('Keahlian (pisahkan dengan koma)', 'skills', 'required maxlength="500" placeholder="Desain, Riset"')}<div class="wk-pair">${field('Kapasitas termasuk kamu', 'member_limit', 'required min="1" max="30"', '4', 'number')}${select('Cara kerja', 'location_mode', lists.modes)}</div>${field('Lokasi (opsional)', 'location_label', 'maxlength="160"')}${field('Tenggat (opsional)', 'deadline', '', '', 'date')}${select('Kompensasi', 'compensation_type', { unpaid: 'Sukarela', fixed: 'Anggaran tetap', hourly: 'Per jam' })}<div class="wk-pair" data-budget hidden>${field('Minimum (Rp)', 'budget_min', 'min="0" max="1000000000" step="any"', '', 'number')}${field('Maksimum (Rp)', 'budget_max', 'min="0" max="1000000000" step="any"', '', 'number')}</div></fieldset>`,
        'Terbitkan proyek',
        async (data) => {
            data.skills = csv(data.skills);
            if (data.compensation_type === 'unpaid') {
                delete data.budget_min;
                delete data.budget_max;
            }
            const path = previous
                ? '/api/projects/' + key(previous.public_id) + '/publish'
                : '/api/projects';
            const result = await service.api(path, { method: 'POST', body: data });
            location.assign(projectHref(result.public_id));
        },
        trigger,
    );
    const sync = () =>
        (form.querySelector('[data-budget]').hidden = form.elements.compensation_type.value === 'unpaid');
    form.elements.compensation_type.onchange = sync;
    form.elements.project_type.onchange = () => {
        if (form.elements.project_type.value === 'paid') form.elements.compensation_type.value = 'fixed';
        sync();
    };
    attachDraft(form, previous);
    sync();
}

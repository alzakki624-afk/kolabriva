import {area, button, csv, dateLabel, esc, field, formDialog, key, panel, projectHref, select, service} from './ui.js';

import { enabled } from './modules.js';

const stageLabels = {
    draft: 'Draf pribadi', published: 'Dipublikasikan', reviewing: 'Seleksi kandidat', forming_team: 'Pembentukan tim',
    active: 'Sedang dikerjakan', submitted: 'Hasil menunggu pemeriksaan', revision_requested: 'Perlu revisi',
    completed: 'Selesai', cancelled: 'Dibatalkan', archived: 'Diarsipkan',
};
const actions = {
    reviewing: 'Mulai seleksi kandidat', forming_team: 'Bentuk tim', active: 'Mulai pengerjaan', submitted: 'Serahkan hasil',
    revision_requested: 'Minta revisi', cancelled: 'Batalkan proyek', archived: 'Arsipkan proyek',
};

export function attachDraft(form, draft) {
    if (draft) {
        for (const input of form.elements) {
            if (input.name && draft[input.name] != null) input.value = draft[input.name];
        }
        form.elements.skills.value = (draft.skills || []).join(', ');
        form.elements.deadline.value = (draft.deadline || '').slice(0,10);
    }
    const save = document.createElement('button');
    save.type = 'button';
    save.className = 'wk-button';
    save.textContent = 'Simpan draf pribadi';
    form.querySelector('[type=submit]').after(save);
    save.onclick = async () => {
        const data = Object.fromEntries(new FormData(form));
        data.skills = csv(data.skills);
        if (data.compensation_type === 'unpaid') {
            delete data.budget_min;
            delete data.budget_max;
        }
        save.disabled = true;
        const submit = form.querySelector('[type=submit]');
        submit.disabled = true;
        try {
            const path = draft ? '/api/projects/' + key(draft.public_id) + '/draft' : '/api/project-drafts';
            const saved = await service.api(path,{method:draft ? 'PATCH' : 'POST',body:data});
            location.assign(projectHref(saved.public_id));
        } catch (error) {
            form.querySelector('[role=alert]').textContent = Object.values(error.errors || {}).flat().join(' ') || error.message;
        } finally {
            submit.disabled = save.disabled = false;
        }
    };
}

export function lifecyclePanel(project, owner) {
    const history = project.stage_history || [];
    const available = enabled('projects') ? project.stage_actions || [] : [];
    const stage = project.workflow_stage || (project.status === 'open' ? 'published' : project.status);
    const historyMarkup = history.map(event => {
        const url = event.evidence_url;
        const evidence = typeof url === 'string' && /^https:\/\//i.test(url)
            ? ` <a class="wk-text" href="${esc(url)}" rel="noopener noreferrer" target="_blank">Lihat hasil</a>` : '';
        return `<li><strong>${esc(stageLabels[event.stage])}</strong> · ${esc(dateLabel(event.created_at))}${event.note ? '<p>'+esc(event.note)+'</p>' : ''}${evidence}</li>`;
    }).join('');
    return panel('Tahap proyek',
        '<p>'+esc(stageLabels[stage] || stage)+'</p>' +
        (enabled('projects') && owner && stage === 'draft' ? button('edit-draft','Lanjutkan draf','edit') : '') +
        (available.length ? button('stage','Perbarui tahap','arrow') : '') +
        (historyMarkup ? '<details><summary>Riwayat proyek</summary><ul>'+historyMarkup+'</ul></details>' : ''));
}

export function stageDialog(project, refresh, trigger) {
    const choices = Object.fromEntries(project.stage_actions.map(value => [value, actions[value]]));
    const form = formDialog('Perbarui tahap proyek',
        select('Tindakan','stage',choices) + area('Catatan untuk tim','note','minlength="10" maxlength="1500"') +
        field('Tautan hasil (HTTPS, opsional)','evidence_url','maxlength="2048"','','url'),
        'Konfirmasi perubahan', async data => {
            if (data.stage !== 'submitted') delete data.evidence_url;
            await service.api('/api/projects/'+key(project.public_id)+'/stage',{method:'POST',body:data});
            service.closeDialog();
            service.toast('Tahap proyek diperbarui.');
            await refresh();
        },trigger);
    const sync = () => {
        const next = form.elements.stage.value;
        form.elements.note.required = ['submitted','revision_requested','cancelled'].includes(next);
        form.elements.evidence_url.closest('label').hidden = next !== 'submitted';
    };
    form.elements.stage.onchange = sync;
    sync();
}

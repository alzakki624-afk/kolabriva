import { area, esc, field, formDialog, key, same, select, service } from './ui.js';

export function planningNotes(task, tasks) {
    const notes = task.planning_notes;
    if (!notes) return '';
    const parent = tasks.find((row) => same(row.id, notes.depends_on));
    const parts = [notes.role, 'Perkiraan ' + notes.estimated_hours + ' jam'];
    if (parent) parts.push('Setelah ' + parent.title);
    return '<small>' + esc(parts.join(' · ')) + '</small>';
}

export function openTaskPlanner(project, refresh, trigger) {
    const path = '/api/projects/' + key(project.public_id) + '/task-plan';
    let approvedGoal = '';
    const makePlan = () => service.api(path, {
        method: 'POST',
        body: approvedGoal ? { goal: approvedGoal, goal_approved: true } : {},
    });
    const assignees = { '': 'Belum ditugaskan' };
    for (const member of project.members) {
        if (member.member_status === 'active')
            assignees[member.user_id] = member.user?.name || 'Anggota';
    }

    function edit(plan) {
        const cards = plan.tasks.map((task) => {
            const n = task.slot;
            const dependencies = { '': 'Dapat dimulai langsung' };
            for (const earlier of plan.tasks.filter((row) => row.slot < n)) {
                dependencies[earlier.slot] = 'Tugas ' + earlier.slot + ' · ' + earlier.title;
            }
            return `<fieldset><legend><label><input type="checkbox" name="pick-${n}" checked> Tugas ${n}</label></legend>
                <div class="wk-vstack" data-plan-fields="${n}">
                    ${field('Nama tugas', 'title-' + n, 'required minlength="3" maxlength="180"', task.title)}
                    ${area('Rincian', 'details-' + n, 'maxlength="800"', task.details)}
                    <div class="wk-pair">${field('Peran yang disarankan', 'role-' + n, 'required maxlength="80"', task.role)}
                    ${field('Perkiraan waktu (jam)', 'hours-' + n, 'required min="1" max="80" step="1"', task.estimated_hours, 'number')}</div>
                    ${select('Tugas pendahulu', 'depends-' + n, dependencies, task.depends_on)}
                    ${select('Penanggung jawab', 'assignee-' + n, assignees, '')}
                </div></fieldset>`;
        });
        const form = formDialog(
            'Tinjau usulan tugas',
            '<p>Pilih dan sunting tugas yang ingin dimasukkan ke papan. Usulan berlaku 20 menit.</p>' +
                cards.join('') +
                '<button type="button" class="wk-text" data-plan-regenerate>Ganti dengan usulan baru</button>',
            'Tambahkan tugas terpilih',
            async (data, currentForm) => {
                const tasks = plan.tasks
                    .filter(({ slot }) => data['pick-' + slot])
                    .map(({ slot }) => ({
                        slot,
                        title: data['title-' + slot],
                        details: data['details-' + slot],
                        role: data['role-' + slot],
                        estimated_hours: Number(data['hours-' + slot]),
                        depends_on: Number(data['depends-' + slot]) || null,
                        assigned_to: Number(data['assignee-' + slot]) || null,
                    }));
                if (!tasks.length) throw new Error('Pilih sedikitnya satu tugas.');
                if (
                    tasks.some(
                        (row) => row.depends_on && !tasks.some((other) => other.slot === row.depends_on),
                    )
                ) {
                    throw new Error(
                        'Pilih juga tugas pendahulu atau ubah menjadi “Dapat dimulai langsung”.',
                    );
                }
                const regenerate = currentForm.querySelector('[data-plan-regenerate]');
                regenerate.disabled = true;
                try {
                    await service.api(path + '/apply', {
                        method: 'POST',
                        body: { proposal: plan.proposal, tasks },
                    });
                    if (currentForm.isConnected) service.closeDialog();
                    service.toast(tasks.length + ' tugas ditambahkan ke papan.');
                    await refresh();
                } finally {
                    regenerate.disabled = false;
                }
            },
            trigger,
        );
        for (const { slot } of plan.tasks) {
            form.elements['pick-' + slot].onchange = (event) => {
                const region = form.querySelector('[data-plan-fields="' + slot + '"]');
                region.hidden = !event.target.checked;
                for (const input of region.querySelectorAll('input, textarea, select'))
                    input.disabled = region.hidden;
            };
        }
        const regenerate = form.querySelector('[data-plan-regenerate]');
        regenerate.onclick = async () => {
            const submit = form.querySelector('[type=submit]');
            regenerate.disabled = submit.disabled = true;
            for (const group of form.querySelectorAll('fieldset')) group.disabled = true;
            const box = form.querySelector('[role=alert]');
            box.textContent = 'Menyiapkan usulan pengganti…';
            try {
                const fresh = await makePlan();
                if (form.isConnected && form.closest('dialog')?.open) edit(fresh);
            } catch (error) {
                box.textContent =
                    error.status === 429
                        ? 'Batas tiga usulan dalam sepuluh menit tercapai. Kamu masih dapat memakai usulan ini.'
                        : error.message;
            } finally {
                for (const group of form.querySelectorAll('fieldset')) group.disabled = false;
                regenerate.disabled = submit.disabled = false;
            }
        };
    }

    const suggestedGoal = (project.summary || '').slice(0, 500)
        .replace(/[\w.+-]+@[\w.-]+\.[\w-]+|https?:\/\/\S+|(?:\+?\d[\s().-]*){8,}/giu, '[kontak dihapus]')
        .slice(0, 500);
    formDialog(
        'Pecah proyek menjadi tugas',
        '<p>Copilot mengirim kategori, jenis proyek, cara kerja, dan kapasitas tim. Teks di bawah juga dikirim ke penyedia AI jika kamu menyertakannya.</p>' +
            area('Tujuan yang akan dikirim (opsional)', 'goal', 'maxlength="500"', suggestedGoal) +
            '<p>Hapus nama, kontak, atau informasi pribadi. Kamu dapat mengosongkan tujuan.</p>',
        'Minta usulan AI',
        async (data, form) => {
            approvedGoal = data.goal.trim();
            const plan = await makePlan();
            if (form.isConnected && form.closest('dialog')?.open) edit(plan);
        },
        trigger,
    );
}

import { service, esc, field, area, select, csv, formDialog, button, href } from './ui.js';
import { avatarEditor, bindAvatarEditor } from './avatar-editor.js';
import { enabled, moduleLabel } from './modules.js';

const profileGoals = [
    'Teman proyek',
    'Partner kompetisi',
    'Teman belajar',
    'Partner bisnis',
    'Kolaborator riset',
    'Mentor sebaya',
];
export { profileGoals };
export function profileScore(user) {
    return [user.name, user.study_program, user.skills?.length, user.interests?.length, user.bio].filter(
        Boolean,
    ).length;
}
export function editProfile(ctx, trigger, onboarding = false) {
    const initial = ctx.user;
    let values = {
        ...initial,
        skills: initial.skills?.join(', '),
        interests: initial.interests?.join(', '),
        hours_per_week: initial.availability?.hours_per_week,
    };
    const stepTitles = ['Profil kampus', 'Keahlian dan minat', 'Privasi dan langkah berikutnya'];
    function step(index) {
        const fields = [
            avatarEditor(ctx.user) +
                field('Nama tampilan', 'name', 'required minlength="2" maxlength="120"', values.name) +
                field('Program studi', 'study_program', 'maxlength="140"', values.study_program) +
                field('Fakultas', 'faculty', 'maxlength="140"', values.faculty) +
                field('Semester (opsional)', 'semester', 'min="1" max="20"', values.semester, 'number'),
            field(
                'Keahlian (pisahkan dengan koma)',
                'skills',
                'maxlength="1200" placeholder="Contoh: Figma, Fotografi"',
                values.skills,
            ) +
                field(
                    'Minat dan tujuan (pisahkan dengan koma)',
                    'interests',
                    'maxlength="1200"',
                    values.interests,
                ) +
                `<div class="wk-goal-options" aria-label="Tambahkan tujuan kolaborasi">${profileGoals.map((g) => `<button class="wk-goal" type="button" data-goal="${esc(g)}">${esc(g)}</button>`).join('')}</div>` +
                field(
                    'Ketersediaan (jam per minggu)',
                    'hours_per_week',
                    'min="0" max="168"',
                    values.hours_per_week,
                    'number',
                ),
            area('Perkenalan singkat (opsional)', 'bio', 'maxlength="1000"', values.bio) +
                select(
                    'Siapa yang boleh menemukan profilmu?',
                    'visibility',
                    { private: 'Hanya saya', tenant: 'Anggota kampus' },
                    values.visibility || 'private',
                ) +
                (onboarding
                    ? select('Setelah menyimpan profil', 'next', {
                          overview: 'Buka dasbor',
                          ...(enabled('explore') ? {explore: moduleLabel('explore')} : {}),
                          ...(enabled('people') ? {people: moduleLabel('people','Temukan teman')} : {}),
                      })
                    : ''),
        ];
        const body = `<div class="wk-wizard-step"><small>Langkah ${index + 1} dari 3</small><progress value="${index + 1}" max="3"></progress></div><fieldset><legend>${stepTitles[index]}</legend>${fields[index]}</fieldset>${index ? '<button class="wk-text" type="button" data-previous>Kembali</button>' : ''}`;
        const form = formDialog(
            onboarding ? 'Selamat datang di Kolabriva' : 'Edit profil',
            body,
            index === 2 ? 'Simpan profil' : 'Lanjutkan',
            async (data) => {
                values = { ...values, ...data };
                if (index < 2) {
                    step(index + 1);
                    return;
                }
                const { name, faculty, study_program, semester, bio, visibility, hours_per_week } =
                    values;
                const payload = {
                    name,
                    faculty,
                    study_program,
                    semester,
                    bio,
                    visibility,
                    skills: csv(values.skills),
                    interests: csv(values.interests),
                    availability: {
                        hours_per_week:
                            hours_per_week === '' || hours_per_week == null
                                ? null
                                : Number(hours_per_week),
                    },
                };
                const response = await service.api('/api/profile', { method: 'PATCH', body: payload });
                ctx.user = { ...ctx.user, ...response };
                service.closeDialog();
                service.toast('Profil disimpan.');
                if (onboarding && data.next !== 'overview') location.assign(href(data.next));
                else await ctx.refresh();
            },
            trigger,
        );
        if (index === 0) bindAvatarEditor(form, ctx);
        form.querySelector('[data-previous]')?.addEventListener('click', () => {
            values = { ...values, ...Object.fromEntries(new FormData(form)) };
            step(index - 1);
        });
        form.querySelectorAll('[data-goal]').forEach((tag) => {
            const input = form.elements.interests;
            const sync = () =>
                tag.setAttribute('aria-pressed', csv(input.value).includes(tag.dataset.goal));
            sync();
            tag.onclick = () => {
                const active = csv(input.value);
                input.value = (
                    active.includes(tag.dataset.goal)
                        ? active.filter((s) => s !== tag.dataset.goal)
                        : [...active, tag.dataset.goal]
                ).join(', ');
                input.dispatchEvent(new Event('input'));
            };
            input.addEventListener('input', sync);
        });
        if (index) form.querySelector('input,textarea,select')?.focus();
    }
    step(0);
}
export function profileProgress(user) {
    const score = profileScore(user);
    if (score === 5) return '';
    return `<section class="wk-profile-reminder glass"><div><h2>Lengkapi profil kampus</h2><p>${score} dari 5 bagian terisi</p><progress aria-label="Kelengkapan profil" max="5" value="${score}"></progress></div>${button('profile', 'Lengkapi profil', 'edit')}</section>`;
}

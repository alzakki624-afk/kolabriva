import { initializeNavigation } from './workspace/navigation.js';
import { enabled, loadModules, moduleEntry, moduleLabel, moduleDescription } from './workspace/modules.js';
import { featureImage } from './workspace/feature-image.js';
import { campusFeatures, campusFeatureAction } from './workspace/campus-features.js';
import { applyCampusContent } from './workspace/campus-content.js';
import { initializeAvatars, openAvatarEditor } from './workspace/avatar-editor.js';
import { editProfile, profileScore } from './workspace/profile.js';
import { trustActions, trustAction } from './workspace/trust.js';
import {
    service,
    esc,
    key,
    query,
    sections,
    icon,
    href,
    heading,
    link,
    button,
    dateKey,
    dateLabel,
    dialog,
    empty,
    formDialog,
} from './workspace/ui.js';
import { getOverview, overview } from './workspace/overview.js';
import { projectList } from './workspace/project-directory.js';
import { projectDetail } from './workspace/project-room.js';
import { projectAction } from './workspace/projects.js';
import { people, peopleAction } from './workspace/people.js';
import { portfolio, portfolioAction } from './workspace/portfolio.js';
import { notifications, notificationAction } from './workspace/notifications.js';
import { settings } from './workspace/settings.js';
import { ai, aiView, chatAction, fitChatComposer } from './workspace/ai-chat.js';

const entry = document.getElementById('workspace');
const main = document.getElementById('wk-content');
const section =
    query.has('project') && location.pathname === '/app'
        ? 'workspace'
        : location.pathname.split('/')[2] || 'overview';
const ctx = {
    user: null,
    project: null,
    section,
    days: 7,
    selectedDate: dateKey(new Date()),
    notifications: [],
    notificationError: null,
    noticesLoaded: false,
    chatId: null,
    chatDrafts: new Map(),
    refresh,
};
let seenNotifications = null;
let pollRunning = false;
let generation = 0;
let onboardingSeen = false;
let userRequest;
let notificationRequest = 0;
const navigation = initializeNavigation(section, act);
initializeAvatars(ctx, navigation);
function getUser() {
    if (ctx.user) return Promise.resolve(ctx.user);
    userRequest ??= service.api('/api/user').then(user => ctx.user = user).finally(() => { userRequest = null; });
    return userRequest;
}

async function loadNotifications() {
    if (!enabled('notifications')) return;
    const sequence = ++notificationRequest;
    const items = await service.api('/api/notifications');
    if (sequence !== notificationRequest) return;
    const next = new Set(items.map((n) => n.id));
    if (seenNotifications && items.some((n) => !n.read_at && !seenNotifications.has(n.id))) {
        service.chime();
        service.toast('Ada notifikasi baru di ruang kerjamu.');
    }
    seenNotifications = next;
    ctx.notifications = items;
    ctx.noticesLoaded = true;
    ctx.notificationError = null;
}
async function refresh() {
    const current = ++generation;
    main.setAttribute('aria-busy', 'true');
    try {
        await Promise.all([getUser(), loadModules(service.api)]);
        const notices = loadNotifications().catch(error => {
            ctx.notificationError = error.message;
            if (section === 'notifications') throw error;
        });
        const renderPage = async () => {
            if (!enabled(section)) return heading('Modul tidak tersedia', 'Pilih layanan yang masih aktif di kampusmu.', link('overview','Kembali ke beranda','home'));
            if (section === 'overview') {
                const shelf = main.querySelector('[data-initial-projects]');
                const projects = shelf ? JSON.parse(shelf.dataset.initialProjects) : undefined;
                shelf?.removeAttribute('data-initial-projects');
                ctx.overview = await getOverview(ctx.days, ctx.user, projects);
                return overview(ctx.overview, ctx.user, ctx.days, ctx.selectedDate);
            }
            if (section === 'explore' || section === 'projects') return projectList(section);
            if (section === 'workspace') {
                const result = await projectDetail(ctx.user);
                ctx.project = result.project;
                return result.html;
            }
            if (section === 'people') return people(ctx);
            if (section === 'portfolio') return portfolio(ctx);
            if (section === 'ai') return ai(ctx);
            if (section === 'settings') return settings(ctx);
            if (section === 'features') return campusFeatures(ctx.user);
            if (section === 'notifications') {
                ctx.connections = enabled('people') ? await service.api('/api/connections') : [];
                await notices;
                return notifications(ctx);
            }
            return empty(
                'Halaman tidak ditemukan',
                'Pilih halaman dari menu ruang kerja.',
                link('overview', 'Kembali ke ringkasan', 'home'),
            );
        };
        const [page] = await Promise.all([renderPage(), notices]);
        if (current !== generation) return;
        const restorePeriodFocus = document.activeElement?.id === 'wk-period';
        navigation.update(ctx);
        main.innerHTML = page;
        applyModuleHeading();
        if (section === 'overview') void applyCampusContent(main);
        if (section === 'overview' && query.get('profile') === 'edit') {
            query.delete('profile');
            const clean = new URL(location.href);
            clean.searchParams.delete('profile');
            history.replaceState(history.state, '', clean);
            onboardingSeen = true;
            editProfile(ctx, document.getElementById('wk-profile-toggle'));
        }
        if (restorePeriodFocus) main.querySelector('#wk-period')?.focus({ preventScroll: true });
        if (section === 'overview' && !onboardingSeen && profileScore(ctx.user) <= 1) {
            onboardingSeen = true;
            const name = 'kolabriva.welcome.' + ctx.user.id;
            let welcome = true;
            try {
                welcome = !sessionStorage.getItem(name);
                sessionStorage.setItem(name, '1');
            } catch {}
            if (welcome) editProfile(ctx, main, true);
        }
        if (section === 'ai') updateChatLayout();
        document.title = moduleLabel(section, sections[section]?.[0] || 'Ruang kerja') + ' · Kolabriva';
    } catch (e) {
        if (current !== generation) return;
        navigation.update(ctx);
        if (e.status === 404 && section === 'features' && location.pathname.split('/')[3]) {
            main.innerHTML = heading('Fitur tidak tersedia', 'Lihat layanan yang saat ini tersedia di kampusmu.',
                link('features', 'Lihat fitur kampus', 'grid'), 'features');
        } else {
            main.innerHTML = empty('Ruang kerja belum dapat dimuat', e.message, button('retry', 'Coba lagi'));
        }
    } finally {
        if (current === generation) main.setAttribute('aria-busy', 'false');
    }
}
function updateChatLayout() {
    fitChatComposer(main.querySelector('#wk-chat-form textarea'));
    const log = main.querySelector('.wk-chat-log');
    if (log) log.scrollTop = log.scrollHeight;
}
function applyModuleHeading() {
    const head = main.querySelector('.wk-heading');
    if (!head || !enabled(section) || (section === 'features' && location.pathname.split('/')[3])) return;
    const title = head.querySelector('h1');
    if (title) title.textContent = moduleLabel(section, title.textContent);
    const sub = head.querySelector('p');
    if (sub) sub.textContent = moduleDescription(section, sub.textContent);
    head.insertAdjacentHTML('afterend', featureImage(moduleEntry(section), 'wk-module-cover'));
}
ctx.renderChat = () => {
    main.innerHTML = aiView(ctx);
    applyModuleHeading();
    updateChatLayout();
};
entry.addEventListener('input', (event) => {
    if (event.target.matches('#wk-chat-form textarea')) {
        ctx.chatDrafts.set(ctx.chatId, event.target.value);
        fitChatComposer(event.target);
    }
});

const projectActions = new Set([
    'create',
    'share',
    'apply',
    'task',
    'ai-tasks',
    'edit-draft',
    'stage',
    'complete',
    'accept-app',
    'decline-app',
    'decline-invite',
    'accept-invite',
    'matches',
    'invite',
]);
async function act(action, value, trigger) {
    if (action.startsWith('feature-')) return campusFeatureAction(action,value,trigger,refresh);
    if (action === 'avatar') {
        await getUser();
        return openAvatarEditor(ctx, trigger);
    }
    if (action === 'profile') {
        await getUser();
        return editProfile(ctx, trigger);
    }
    if (action === 'person' && section !== 'people') {
        await getUser();
        ctx.connections = await service.api('/api/connections');
    }
    if (trustActions.has(action)) return trustAction(action, ctx, value, trigger);
    if (action === 'retry') return refresh();
    if (action === 'menu')
        return dialog(
            'Ruang kerja',
            `<nav class="wk-menu" aria-label="Menu semua halaman">${navigation.menu()}</nav>`,
            trigger,
        );
    if (action === 'day') {
        ctx.selectedDate = value;
        main.innerHTML = overview(ctx.overview, ctx.user, ctx.days, value);
        void applyCampusContent(main);
        main.querySelector(`[data-wk="day"][data-value="${CSS.escape(value)}"]`)?.focus({
            preventScroll: true,
        });
        return;
    }
    if (action === 'agenda') {
        const items = ctx.overview.summary.upcoming;
        return dialog(
            'Tenggat mendatang',
            items.length
                ? items
                      .map(
                          (p) =>
                              `<a class="wk-row wk-menu-link" href="${esc(href('workspace', { project: p.public_id }))}">${icon('calendar')}<div><strong>${esc(p.title)}</strong><small>${esc(dateLabel(p.deadline))}</small></div></a>`,
                      )
                      .join('')
                : empty(
                      'Belum ada tenggat',
                      'Proyek yang kamu ikuti akan muncul ketika tenggat ditetapkan.',
                      link('projects', 'Proyek saya', 'folder'),
                  ),
            trigger,
        );
    }
    if (action === 'logout') {
        formDialog(
            'Keluar dari Kolabriva?',
            '<p>Sesi di perangkat ini akan diakhiri.</p>',
            'Keluar',
            async () => {
                await service.api('/logout', { method: 'POST', body: {} });
                location.replace('/login');
            },
            trigger,
        );
        return;
    }
    if (projectActions.has(action)) await projectAction(action, ctx, value, trigger);
    else if (['person', 'preview-profile', 'connect', 'accept-friend', 'dismiss', 'remove'].includes(action)) await peopleAction(action, ctx, value, trigger);
    else if (['add-work', 'work-visibility', 'work-detail'].includes(action)) await portfolioAction(action, ctx, value, trigger);
    else if (action === 'read' || action === 'read-all') await notificationAction(action, ctx, value, trigger);
    else await chatAction(action, ctx, value, trigger);
}
document.addEventListener('click', async (event) => {
    const trigger = event.target.closest('[data-wk]');
    if (!trigger || trigger.disabled || trigger.dataset.pending) return;
    trigger.dataset.pending = '1';
    try {
        await act(trigger.dataset.wk, trigger.dataset.value, trigger);
    } catch (e) {
        service.toast(e.message);
    } finally {
        delete trigger.dataset.pending;
    }
});
entry.addEventListener('change', async (event) => {
    const el = event.target;
    if (el.id === 'wk-period') {
        ctx.days = Number(el.value);
        await refresh();
    } else if (el.dataset.task) {
        el.disabled = true;
        try {
            await service.api('/api/tasks/' + key(el.dataset.task), {
                method: 'PATCH',
                body: { status: el.value },
            });
            await refresh();
        } catch (e) {
            el.value = el.dataset.previous;
            service.toast(e.message);
        } finally {
            el.disabled = false;
        }
    }
});
entry.addEventListener('submit', async (event) => {
    const form = event.target;
    if (!['wk-comment', 'wk-chat-form'].includes(form.id)) return;
    event.preventDefault();
    const submit = form.querySelector('button');
    if (submit.disabled || !form.reportValidity()) return;
    const draft = form.elements.body || form.elements.message;
    const originalChat = ctx.chatId;
    const originalText = draft.value;
    const initialButton = submit.innerHTML;
    form.setAttribute('aria-busy', 'true');
    draft.readOnly = true;
    submit.disabled = true;
    let writing = false;
    try {
        if (form.id === 'wk-comment') {
            await service.api('/api/projects/' + key(ctx.project.public_id) + '/comments', {
                method: 'POST',
                body: { body: form.elements.body.value },
            });
            await refresh();
            service.toast('Pesan terkirim ke tim.');
        } else {
            writing = true;
            submit.textContent = 'Sedang menulis…';
            const text = form.elements.message.value.trim();
            if (text.length < 2) {
                service.toast('Tulis sedikitnya dua karakter.');
                return;
            }
            const response = await service.api('/api/ai/chat', {
                method: 'POST',
                body: { conversation_id: ctx.chatId, message: text },
            });
            if (ctx.chatDrafts.get(originalChat) === originalText) ctx.chatDrafts.delete(originalChat);
            if (!form.isConnected || ctx.chatId !== originalChat) return;
            const focusComposer = form.contains(document.activeElement);
            ctx.chatId = response.conversation_id;
            await refresh();
            if (focusComposer && document.activeElement === document.body) {
                main.querySelector('#wk-chat-form textarea')?.focus({preventScroll: true});
            }
        }
    } catch (e) {
        service.toast(e.message);
        if (writing && form.isConnected && [502, 503].includes(e.status) && e.conversation_id) {
            try {
                ctx.chats = await service.api('/api/ai/conversations');
                ctx.chatId = e.conversation_id || ctx.chatId || ctx.chats[0]?.public_id;
                if (originalChat !== ctx.chatId && ctx.chatDrafts.get(originalChat) === originalText) ctx.chatDrafts.delete(originalChat);
                ctx.chatDrafts.set(ctx.chatId, originalText);
                ctx.renderChat();
            } catch {}
        }
    } finally {
        form.setAttribute('aria-busy', 'false');
        draft.readOnly = false;
        submit.disabled = false;
        if (writing && submit.isConnected) submit.innerHTML = initialButton;
    }
});
async function poll() {
    if (document.hidden || !ctx.user || pollRunning || main.getAttribute('aria-busy') === 'true') return;
    pollRunning = true;
    try {
        const before = ctx.notifications.map((n) => [n.id, n.read_at]).join();
        await loadNotifications();
        navigation.update(ctx);
        const after = ctx.notifications.map((n) => [n.id, n.read_at]).join();
        if (before !== after) {
            if (section === 'notifications') {
                ctx.connections = enabled('people') ? await service.api('/api/connections') : [];
                main.innerHTML = notifications(ctx);
                applyModuleHeading();
            }
        }
    } catch {
    } finally {
        pollRunning = false;
    }
}
if (entry) {
    if (section === 'ai') {
        const resizeComposer = () => fitChatComposer(main.querySelector('#wk-chat-form textarea'));
        window.addEventListener('resize', resizeComposer);
        document.fonts?.ready.then(resizeComposer);
    }
    navigation.update(ctx);
    refresh();
    setInterval(poll, 60000);
    document.addEventListener('visibilitychange', () => {
        if (!document.hidden) poll();
    });
}

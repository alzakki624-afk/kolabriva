import {
    avatar,
    esc,
    key,
    same,
    query,
    link,
    button,
    icon,
    empty,
    heading,
    panel,
    formDialog,
    dateLabel,
    projectHref,
    saveChanges,
} from './ui.js';
import { enabled } from './modules.js';
import { connectionPeer, connectionControls } from './people.js';

export function notifications(ctx) {
    const allItems = ctx.notifications;
    const unreadOnly = query.get('tab') === 'unread';
    const items = unreadOnly ? allItems.filter((n) => !n.read_at) : allItems;
    let previousDay = null;
    const unread = allItems.filter((n) => !n.read_at).length;
    return (
        heading(
            'Notifikasi',
            'Undangan, progres proyek, dan permintaan teman.',
            unread ? button('read-all', 'Tandai semua dibaca', 'check') : '',
        ) +
        '<nav class="wk-browse-tabs" aria-label="Filter notifikasi">' +
        link('notifications', 'Semua', '', unreadOnly ? 'wk-tab' : 'wk-tab active') +
        link('notifications', 'Belum dibaca', '', unreadOnly ? 'wk-tab active' : 'wk-tab', {
            tab: 'unread',
        }) +
        '</nav>' +
        panel(
            'Aktivitas terbaru',
            items.length
                ? items
                      .map((n) => {
                          const c =
                              n.data?.connection_id &&
                              ctx.connections?.find((c) => same(c.id, n.data.connection_id));
                          const sender = c && connectionPeer(c, ctx.user);
                          const senderMark =
                              n.actor_avatar_url || sender?.name
                                  ? avatar({
                                        id: n.data?.actor_id ?? sender?.id,
                                        name: sender?.name || 'Kampus',
                                        avatar_url: n.actor_avatar_url,
                                    })
                                  : `<span class="wk-note-icon">${icon(n.type.includes('connection') ? 'people' : 'bell')}</span>`;
                          const day = dateLabel(n.created_at, {
                              weekday: 'long',
                              day: 'numeric',
                              month: 'long',
                          });
                          const label =
                              day === previousDay ? '' : `<h3 class="wk-note-day">${esc(day)}</h3>`;
                          previousDay = day;
                          return `${label}<article class="wk-note ${n.read_at ? '' : 'is-new'}">${senderMark}<div><h3>${esc(n.title)}</h3><p>${esc(n.body)}</p><small>${esc(dateLabel(n.created_at, { day: 'numeric', month: 'long', hour: '2-digit', minute: '2-digit' }))}</small><div class="wk-toolbar">${c?.status === 'pending' && same(c.addressee_id, ctx.user.id) ? connectionControls(connectionPeer(c, ctx.user), ctx.connections, ctx.user) : ''}${enabled('workspace') && n.data?.project_id ? `<a href="${esc(projectHref(n.data.project_id))}" class="wk-text">Lihat proyek ${icon('arrow')}</a>` : ''}${!n.read_at ? button('read', 'Tandai dibaca', '', 'wk-text', n.id) : ''}</div></div></article>`;
                      })
                      .join('')
                : unreadOnly && allItems.length
                  ? empty(
                        'Semua notifikasi sudah dibaca',
                        'Buka riwayat untuk melihat pembaruan sebelumnya.',
                        link('notifications', 'Lihat semua notifikasi'),
                    )
                  : empty('Belum ada notifikasi', 'Undangan dan kabar dari tim akan muncul di sini.'),
            `<span class="wk-badge">${unread} baru</span>`,
        )
    );
}
export async function notificationAction(action, ctx, value, trigger) {
    if (action === 'read')
        await saveChanges(
            ctx,
            '/api/notifications/' + key(value) + '/read',
            'PATCH',
            {},
            'Notifikasi ditandai dibaca.',
        );
    else if (action === 'read-all')
        formDialog(
            'Tandai semua dibaca?',
            '<p>Semua pembaruan di pusat notifikasi akan ditandai sudah dibaca.</p>',
            'Tandai semua dibaca',
            () =>
                saveChanges(
                    ctx,
                    '/api/notifications/read-all',
                    'POST',
                    {},
                    'Semua notifikasi ditandai dibaca.',
                ),
            trigger,
        );
}

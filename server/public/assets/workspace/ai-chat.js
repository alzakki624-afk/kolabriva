import { service, esc, key, same, query, button, icon, heading, area, formDialog, dialog } from './ui.js';
import { aiIntents } from './ai-intents.js';
import { createProject } from './project-editor.js';
import { moduleLabel, moduleDescription } from './modules.js';

export function fitChatComposer(input) {
    if (!input || CSS.supports('field-sizing', 'content')) return;
    const style = getComputedStyle(input);
    const maximum = parseFloat(style.maxHeight);
    const previousScroll = input.scrollTop;
    input.style.height = style.minHeight;
    const border = input.offsetHeight - input.clientHeight;
    const desired = input.scrollHeight + border;
    input.style.height = Math.min(desired, maximum) + 'px';
    input.style.overflowY = desired > maximum ? 'auto' : 'hidden';
    if (desired > maximum) input.scrollTop = previousScroll;
}

export async function ai(ctx) {
    ctx.chats = await service.api('/api/ai/conversations');
    const prefill = ctx.openedAi
        ? ''
        : (aiIntents.find((item) => item.id === query.get('mulai'))?.prompt ?? '');
    ctx.openedAi = true;
    return aiView(ctx, prefill);
}
export function aiView(ctx, prefill = '') {
    prefill = ctx.chatDrafts.get(ctx.chatId) ?? prefill;
    const current = ctx.chats.find((c) => same(c.public_id, ctx.chatId));
    const messages = [...(current?.messages || [])].sort((a, b) => Number(a.id) - Number(b.id));
    return (
        heading(
            moduleLabel('ai'),
            moduleDescription('ai','Rencanakan proyek bersama asisten Kolabriva.'),
            button('new-chat', 'Percakapan baru', 'plus'),
        ) +
        `<div class="wk-chat-layout"${ctx.chats.length < 4 ? ' data-compact-history' : ''}><section class="wk-chat glass"><div class="wk-widget-head"><h2>${esc(current?.title || 'Percakapan baru')}</h2>${current ? button('delete-chat', 'Hapus percakapan', '', 'wk-text', current.public_id) : icon('spark')}</div><div class="wk-chat-log"${messages.length ? '' : ' data-empty'} role="log" aria-live="polite">${messages.length ? messages.map((m) => `<div class="wk-message ${m.role === 'user' ? 'from-user' : 'from-ai'}"><small>${m.role === 'user' ? 'Kamu' : 'Kolabriva AI'}</small><p>${esc(m.content)}</p>${m.role === 'assistant' ? button('copy-response', 'Salin', '', 'wk-text', m.id) + button('draft-response', 'Gunakan sebagai draf', '', 'wk-text', m.id) : ''}</div>`).join('') : `<div class="wk-chat-start"><span>${icon('spark')}</span><h3>Apa yang ingin kamu kerjakan?</h3><div class="wk-toolbar">${aiIntents.map((item) => button('prompt', item.label, '', 'wk-button', item.prompt)).join('')}</div></div>`}</div><form id="wk-chat-form" class="wk-chat-compose"><label class="wk-field">Pesan<textarea name="message" minlength="2" maxlength="6000" required rows="2" placeholder="Ceritakan tujuan dan batasan proyekmu…">${esc(prefill)}</textarea></label><button class="wk-button wk-primary" aria-label="Kirim pesan">${icon('send')}<span>Kirim pesan</span></button></form><small>Pesan diproses oleh penyedia AI dan tersimpan di riwayat hingga dihapus. Periksa saran sebelum dipakai. Hindari data pribadi dan rahasia.</small></section><aside class="wk-chat-history glass"><h2>Riwayat percakapan</h2>${ctx.chats.length ? ctx.chats.map((c) => button('chat', c.title, 'mail', same(ctx.chatId, c.public_id) ? 'wk-history-item active' : 'wk-history-item', c.public_id)).join('') : '<p>Pesan pertamamu akan memulai riwayat.</p>'}</aside></div>`
    );
}
export async function chatAction(action, ctx, value, trigger) {
    if (action === 'delete-chat') {
        formDialog(
            'Hapus percakapan?',
            '<p>Semua pesan di percakapan ini akan dihapus dari riwayat Kolabriva.</p>',
            'Hapus percakapan',
            async () => {
                await service.api('/api/ai/conversations/' + key(value), { method: 'DELETE' });
                ctx.chatDrafts.delete(value);
                ctx.chatId = null;
                service.closeDialog();
                await ctx.refresh();
            },
            trigger,
        );
    } else if (action === 'copy-response' || action === 'draft-response') {
        const msg = ctx.chats
            .find((c) => same(c.public_id, ctx.chatId))
            ?.messages?.find((m) => same(m.id, value) && m.role === 'assistant');
        if (!msg) return;
        if (action === 'draft-response') return createProject(trigger, msg.content);
        try {
            await navigator.clipboard.writeText(msg.content);
            service.toast('Saran disalin.');
        } catch {
            dialog('Salin saran AI', area('Teks saran', 'copy', 'readonly', msg.content), trigger);
        }
    } else if (action === 'prompt') {
        const input = document.querySelector('#wk-chat-form textarea');
        if (input.readOnly) return;
        const draft = input.value.trimEnd();
        const next =
            !draft || aiIntents.some((item) => item.prompt === draft)
                ? value
                : draft.endsWith(value)
                  ? draft
                  : draft + '\n\n' + value;
        if (next.length > input.maxLength) {
            service.toast(
                'Pesan sudah mendekati batas karakter. Persingkat draf sebelum menambahkan saran.',
            );
            return input.focus();
        }
        input.value = next;
        input.dispatchEvent(new Event('input', { bubbles: true }));
        input.focus();
    } else if (action === 'chat' || action === 'new-chat') {
        const composer = document.querySelector('#wk-chat-form textarea');
        if (composer) ctx.chatDrafts.set(ctx.chatId, composer.value);
        ctx.chatId = action === 'chat' ? value : null;
        ctx.renderChat();
        document.querySelector('#wk-chat-form textarea')?.focus({ preventScroll: true });
    }
}

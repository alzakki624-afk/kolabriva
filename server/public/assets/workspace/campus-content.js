import {service} from './ui.js';
import {moduleEntry, moduleLabel} from './modules.js';
import {featureImageUrl} from './feature-image.js';

const discovery = {
    'workspace-discover-people': '.wk-discover-people',
    'workspace-discover-projects': '.wk-discover-projects',
};
let pending;

export async function applyCampusContent(main) {
    try {
        pending ??= service.api('/api/campus/content');
        const {data} = await pending;
        for (const item of data) {
            const photo = /^\/api\/campus\/content\/[0-9a-f-]{36}\/image(?:\?v=[a-zA-Z0-9_-]+)?$/.test(item.image_url || '') ? item.image_url : null;
            if (item.slot === 'workspace-studio') {
                const card = main.querySelector('.wk-ai-card');
                if (!card) continue;
                if (item.title) card.querySelector('h2').textContent = moduleLabel('ai',item.title);
                if (item.body) card.querySelector('.wk-ai-action p').textContent = item.body;
                if (photo && !featureImageUrl(moduleEntry('ai'))) {
                    const cover = card.querySelector('img');
                    cover.src = photo;
                    cover.alt = item.image_alt_text || '';
                }
            } else if (Object.hasOwn(discovery,item.slot)) {
                const card = main.querySelector(discovery[item.slot]);
                if (!card) continue;
                if (item.title) card.querySelector('h3').textContent = moduleLabel(item.slot === 'workspace-discover-people' ? 'people' : 'explore',item.title);
                if (item.body) card.querySelector('.wk-discover-meta').textContent = item.body;
                if (photo) card.style.backgroundImage = `linear-gradient(0deg,#17273ded,transparent 75%),url("${photo}")`;
            }
        }
    } catch {
        pending = undefined;
    }
}

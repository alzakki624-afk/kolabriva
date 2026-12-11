const motifs = {
    crystal: { wave: 'sine', notes: [[0, 784, .28], [.13, 1175, .41], [.26, 1568, .38]] },
    pulse: { wave: 'triangle', notes: [[0, 392, .11], [.16, 392, .11], [.34, 587, .24]] },
    bloom: { wave: 'sine', notes: [[0, 523, .40], [.11, 659, .45], [.23, 784, .53]] },
};

// Each note decays independently, including the overlapping notes in Mekar.
export function playMotif(context, tone, volume) {
    const motif = motifs[tone];
    if (!motif || !Number.isFinite(volume) || volume <= 0) return () => {};
    const start = context.currentTime + .012;
    const peak = .13 * (Math.min(volume, 100) / 100) ** 1.4;
    const voices = motif.notes.map(([offset, frequency, duration]) => {
        const voice = context.createOscillator();
        const envelope = context.createGain();
        const onset = start + offset;
        voice.type = motif.wave;
        voice.frequency.value = frequency;
        envelope.gain.setValueAtTime(.00001, onset);
        envelope.gain.exponentialRampToValueAtTime(peak, onset + .015);
        envelope.gain.exponentialRampToValueAtTime(.00001, onset + duration);
        voice.connect(envelope).connect(context.destination);
        voice.onended = () => { voice.disconnect(); envelope.disconnect(); };
        voice.start(onset);
        voice.stop(onset + duration + .012);
        return voice;
    });
    return () => { for (const voice of voices) voice.stop(); };
}

export function createNotificationAudio(settings) {
    const AudioEngine = window.AudioContext || window.webkitAudioContext;
    let context;
    let media;
    let mediaActivated = false;
    let mediaId = 0;
    let stopPreview;
    let previewId = 0;
    const enabled = () => settings().sound && settings().notification_volume > 0;

    function mediaPlayer() {
        if (!media && typeof window.Audio === 'function') media = new Audio();
        return media?.canPlayType('audio/wav') ? media : null;
    }
    async function playRecording(tone, volume, isPreview) {
        const player = mediaPlayer();
        if (!player || !motifs[tone] || volume <= 0) return false;
        const id = ++mediaId;
        player.src = new URL('../audio/' + tone + '.wav', import.meta.url).href;
        player.volume = (volume / 100) ** 1.4;
        if (isPreview) stopPreview = () => { if (id === mediaId) player.pause(); };
        let timeout;
        try {
            const started = await Promise.race([
                player.play().then(() => true),
                new Promise(resolve => { timeout = setTimeout(() => resolve(false), 4000); }),
            ]);
            if (!started && id === mediaId) player.pause();
            return started && id === mediaId && !player.paused;
        } catch { return false; }
        finally { clearTimeout(timeout); }
    }
    async function activate() {
        try {
            if (!AudioEngine) {
                mediaActivated = Boolean(mediaPlayer());
                return mediaActivated;
            }
            if (!context || context.state === 'closed') context = new AudioEngine();
            if (context.state === 'running') return true;
            let timeout;
            try {
                await Promise.race([
                    context.resume(),
                    new Promise(resolve => { timeout = setTimeout(resolve, 1500); }),
                ]);
            } finally { clearTimeout(timeout); }
            return context.state === 'running';
        } catch { return false; }
    }
    function onGesture(event) {
        if (event.isTrusted && enabled() && context?.state !== 'running') void activate();
    }
    document.addEventListener('pointerup', onGesture);
    document.addEventListener('keydown', onGesture);

    function cancelPreview() {
        ++previewId;
        stopPreview?.();
        stopPreview = null;
    }
    async function preview(tone, volume) {
        cancelPreview();
        const id = previewId;
        if (!AudioEngine) {
            mediaActivated = true;
            return playRecording(tone, volume, true);
        }
        const ready = await activate();
        if (id !== previewId || !ready || !volume) return false;
        stopPreview = playMotif(context, tone, volume);
        return true;
    }
    function notify() {
        if (!enabled()) return;
        const { notification_tone, notification_volume } = settings();
        if (context?.state === 'running') playMotif(context, notification_tone, notification_volume);
        else if (!AudioEngine && mediaActivated) void playRecording(notification_tone, notification_volume, false);
    }
    return { activate, preview, cancelPreview, notify, enabled };
}

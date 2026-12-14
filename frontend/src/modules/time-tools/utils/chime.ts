export function playChime(): void {
    try {
        const AudioCtx = window.AudioContext;

        if (!AudioCtx) {
            return;
        }

        const context = new AudioCtx();
        const now = context.currentTime;

        [523.25, 659.25].forEach((freq, index) => {
            const oscillator = context.createOscillator();
            const gain = context.createGain();
            oscillator.type = 'sine';
            oscillator.frequency.setValueAtTime(freq, now + index * 0.16);
            gain.gain.setValueAtTime(0.08, now + index * 0.16);
            gain.gain.exponentialRampToValueAtTime(0.001, now + index * 0.16 + 0.35);
            oscillator.connect(gain);
            gain.connect(context.destination);
            oscillator.start(now + index * 0.16);
            oscillator.stop(now + index * 0.16 + 0.36);
        });
    } catch {
        // Ignore browser autoplay restrictions when audio context is blocked.
    }
}

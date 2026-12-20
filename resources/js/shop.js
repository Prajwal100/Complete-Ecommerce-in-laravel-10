import Alpine from 'alpinejs';
import './method-links.js';

window.Alpine = Alpine;

/* Product photo gallery on the product page. */
Alpine.data('gallery', (count) => ({
    active: 0,
    count,
    show(index) {
        this.active = (index + this.count) % this.count;
    },
}));

/* Home page hero slider. */
Alpine.data('slider', (count, interval = 6000) => ({
    active: 0,
    count,
    timer: null,
    init() {
        this.start();
    },
    start() {
        if (this.count > 1 && !window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
            this.timer = setInterval(() => this.next(), interval);
        }
    },
    stop() {
        clearInterval(this.timer);
    },
    go(index) {
        this.active = (index + this.count) % this.count;
    },
    next() {
        this.go(this.active + 1);
    },
    prev() {
        this.go(this.active - 1);
    },
}));

/* Quantity stepper used on the product page and in the cart. */
Alpine.data('quantity', (value = 1, min = 1, max = 1000) => ({
    value: Number(value) || min,
    min,
    max,
    dec() {
        this.value = Math.max(this.min, this.value - 1);
    },
    inc() {
        this.value = Math.min(this.max, this.value + 1);
    },
}));

/* "Listen to this product" button (Nepvox AI text to speech). */
Alpine.data('listenButton', (url) => ({
    url,
    state: 'idle', // idle | loading | ready | error
    message: '',
    audioUrl: '',
    async play() {
        if (this.audioUrl) {
            this.$refs.audio.play();
            return;
        }
        this.state = 'loading';
        this.message = '';
        try {
            const response = await fetch(this.url, {
                method: 'POST',
                headers: {
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content ?? '',
                    'X-Requested-With': 'XMLHttpRequest',
                },
            });
            const data = await response.json().catch(() => ({}));
            if (!response.ok || !data.audio_url) {
                throw new Error(data.message || 'Audio is not available right now.');
            }
            this.audioUrl = data.audio_url;
            this.state = 'ready';
            this.$nextTick(() => this.$refs.audio.play());
        } catch (error) {
            this.state = 'error';
            this.message = error.message;
        }
    },
}));

Alpine.start();

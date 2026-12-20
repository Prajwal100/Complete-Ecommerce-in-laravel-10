import Alpine from 'alpinejs';
import 'trix';
import './method-links.js';

window.Alpine = Alpine;

/* Rich-text editor: no file uploads inside the text (images go through the photo field). */
document.addEventListener('trix-file-accept', (event) => event.preventDefault());

/*
 * Photo field: opens the file manager in a pop-up and keeps the chosen
 * image URL(s), comma-separated, in the hidden input.
 */
Alpine.data('imagePicker', (value = '', multiple = false) => ({
    value: value ?? '',
    get urls() {
        return this.value.split(',').map((url) => url.trim()).filter(Boolean);
    },
    open() {
        window.open('/laravel-filemanager?type=image', 'FileManager', 'width=960,height=640');
        window.SetUrl = (items) => {
            const picked = items.map((item) => item.url);
            this.value = (multiple ? [...this.urls, ...picked] : picked.slice(0, 1)).join(',');
        };
    },
    remove(url) {
        this.value = this.urls.filter((item) => item !== url).join(',');
    },
}));

/* Product form: loads the sub-categories of the chosen category. */
Alpine.data('categoryPicker', (parent = '', child = '') => ({
    parent: String(parent ?? ''),
    child: String(child ?? ''),
    children: [],
    init() {
        this.load(true);
        this.$watch('parent', () => this.load(false));
    },
    async load(keepChild) {
        if (!keepChild) {
            this.child = '';
        }
        this.children = [];
        if (!this.parent) {
            return;
        }
        const token = document.querySelector('meta[name="csrf-token"]')?.content ?? '';
        const response = await fetch(`/admin/category/${this.parent}/child`, {
            method: 'POST',
            headers: { Accept: 'application/json', 'X-CSRF-TOKEN': token },
        });
        const json = response.ok ? await response.json() : null;
        this.children = json?.status ? Object.entries(json.data).map(([id, title]) => ({ id, title })) : [];
    },
}));

/* Dashboard charts; Chart.js is only downloaded on pages that use it. */
Alpine.data('chart', (type, url = null, initial = null) => ({
    async init() {
        const { Chart, registerables } = await import('chart.js');
        Chart.register(...registerables);
        Chart.defaults.font.family = "'Inter Variable', ui-sans-serif, system-ui, sans-serif";
        Chart.defaults.color = '#78716c';

        const data = initial ?? (await fetch(url, { headers: { Accept: 'application/json' } }).then((r) => r.json()));
        const labels = Object.keys(data);
        const values = Object.values(data).map(Number);
        const ink = '#1c1917';

        new Chart(this.$refs.canvas, {
            type,
            data: {
                labels,
                datasets: [
                    type === 'doughnut'
                        ? { data: values, backgroundColor: ['#1c1917', '#e86a33', '#a8a29e', '#f5c7a9', '#57534e', '#d6d3d1'], borderWidth: 0 }
                        : {
                              data: values,
                              borderColor: ink,
                              backgroundColor: type === 'bar' ? ink : 'rgba(28,25,23,0.06)',
                              fill: type === 'line',
                              tension: 0.35,
                              pointRadius: 0,
                              pointHoverRadius: 4,
                              borderRadius: 6,
                          },
                ],
            },
            options: {
                maintainAspectRatio: false,
                plugins: { legend: { display: type === 'doughnut', position: 'bottom' } },
                scales:
                    type === 'doughnut'
                        ? {}
                        : {
                              x: { grid: { display: false } },
                              y: { beginAtZero: true, grid: { color: '#f5f5f4' }, ticks: { precision: 0 } },
                          },
            },
        });
    },
}));

Alpine.start();

import Alpine from 'alpinejs';

// The markup uses named data providers, properties and methods only. Resolve
// identifiers directly so the default dynamic JavaScript evaluator never runs.
Alpine.setEvaluator((element, expression) => (receive = () => {}, options = {}) => {
    const scope = Alpine.mergeProxies([options.scope || {}, ...Alpine.closestDataStack(element)]);
    if (typeof expression === 'function') {
        receive(expression.apply(scope, options.params || []));
        return;
    }
    if (!/^[A-Za-z_$][\w$]*$/.test(expression)) return;
    const value = scope[expression];
    receive(typeof value === 'function' ? value.apply(scope, options.params || []) : value);
});

Alpine.data('navigation', () => ({
    expanded: false,
    get state() { return this.expanded ? 'expanded' : ''; },
    toggle() { this.expanded = !this.expanded; },
    close() { this.expanded = false; },
    closeMenu() { this.close(); document.querySelector('.menu').focus(); },
}));
Alpine.data('themeSwitch', () => ({
    dark: false,
    init() {
        const system = matchMedia('(prefers-color-scheme: dark)');
        const sync = () => { this.dark = document.documentElement.dataset.theme
            ? document.documentElement.dataset.theme === 'dark' : system.matches; };
        sync(); system.addEventListener('change', sync);
    },
    toggle() {
        this.dark = !this.dark;
        const theme = this.dark ? 'dark' : 'light';
        document.documentElement.dataset.theme = theme;
        try { localStorage.setItem('theme', theme); } catch {}
    },
}));
Alpine.data('caseFilters', () => ({
    count: 8,
    get summary() { return this.count + (this.count === 1 ? ' matching case' : ' matching cases'); },
    apply() {
        const filters = [...this.$root.querySelectorAll('[data-filter]')];
        let count = 0;
        this.$root.querySelectorAll('[data-case]').forEach(row => {
            row.hidden = !filters.every(control => !control.value || row.dataset[control.dataset.filter] === control.value);
            if (!row.hidden) count++;
        });
        this.count = count;
    },
    reset() { this.$root.querySelectorAll('select').forEach(control => { control.value = ''; }); this.apply(); },
}));
Alpine.data('gallery', () => ({
    caption: '',
    open(event) {
        if (!this.$refs.dialog.showModal || event.ctrlKey || event.metaKey) return;
        event.preventDefault();
        this.caption = event.currentTarget.dataset.caption;
        this.$refs.image.src = event.currentTarget.href;
        this.$refs.image.alt = this.caption;
        this.$refs.dialog.showModal();
    },
}));
Alpine.data('contactForm', () => ({
    sending: false,
    get label() { return this.sending ? 'Sending…' : 'Send message ↗'; },
    init() { window.addEventListener('pageshow', () => { this.sending = false; }); },
    submit() { this.sending = true; },
}));
Alpine.start();
document.documentElement.classList.add('enhanced');
const links = [...document.querySelectorAll('[data-nav]')];
const sections = links.map(a => document.getElementById(a.dataset.nav)).filter(Boolean);
if (sections.length) {
    let queued = false;
    const update = () => {
        const active = sections.filter(el => el.getBoundingClientRect().top <= 160).pop() || sections[0];
        links.forEach(a => a.dataset.nav === active.id ? a.setAttribute('aria-current','location') : a.removeAttribute('aria-current'));
        queued = false;
    };
    update();
    addEventListener('scroll', () => { if (!queued) { queued = true; requestAnimationFrame(update); } }, { passive: true });
}

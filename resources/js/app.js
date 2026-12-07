import './bootstrap';
import Alpine from 'alpinejs';
import Lenis from 'lenis';
import { gsap } from 'gsap';
import { ScrollTrigger } from 'gsap/ScrollTrigger';

window.Alpine = Alpine;
gsap.registerPlugin(ScrollTrigger);

let lenisInstance = null;

const initCorporateMotion = () => {
    const mm = gsap.matchMedia();

    mm.add('(prefers-reduced-motion: no-preference)', () => {
        lenisInstance = new Lenis({
            duration: 0.9,
            easing: (t) => Math.min(1, 1.001 - Math.pow(2, -10 * t)),
            smoothWheel: true,
            syncTouch: false,
        });

        lenisInstance.on('scroll', ScrollTrigger.update);

        const rafCallback = (time) => {
            lenisInstance?.raf(time * 1000);
        };
        gsap.ticker.add(rafCallback);
        gsap.ticker.lagSmoothing(0);

        document.addEventListener('click', (event) => {
            const anchor = event.target instanceof Element ? event.target.closest('a[href^="#"]') : null;
            if (!anchor || !lenisInstance) return;
            const targetId = anchor.getAttribute('href');
            if (!targetId || targetId === '#') return;
            const targetEl = document.querySelector(targetId);
            if (targetEl) {
                event.preventDefault();
                lenisInstance.scrollTo(targetEl, { offset: -80, duration: 0.9 });
                targetEl.focus({ preventScroll: true });
            }
        });

        const progressRail = document.querySelector('[data-scroll-progress]');
        if (progressRail) {
            gsap.fromTo(
                progressRail,
                { scaleX: 0, transformOrigin: 'left center' },
                {
                    scaleX: 1,
                    ease: 'none',
                    scrollTrigger: {
                        trigger: document.documentElement,
                        start: 'top top',
                        end: 'bottom bottom',
                        scrub: 0.15,
                    },
                }
            );
        }

        const loginStage = document.querySelector('[data-login-stage]');
        if (loginStage) {
            const loginTl = gsap.timeline({ defaults: { ease: 'power3.out' } });
            const parallaxImg = loginStage.querySelector('[data-login-parallax]');
            const loginNav = document.querySelector('[data-login-nav]');
            const heroReveals = loginStage.querySelectorAll('[data-login-reveal]');
            const loginCard = loginStage.querySelector('[data-login-card]');
            const formItems = loginStage.querySelectorAll('[data-login-form-item]');
            const loginFooter = loginStage.querySelector('[data-login-footer]');

            if (parallaxImg) {
                loginTl.fromTo(
                    parallaxImg,
                    { scale: 1.06 },
                    { scale: 1.0, duration: 1.05, ease: 'power2.out' },
                    0
                );

                if (window.matchMedia('(hover: hover) and (pointer: fine)').matches) {
                    const xTo = gsap.quickTo(parallaxImg, 'x', { duration: 0.7, ease: 'power3.out' });
                    const yTo = gsap.quickTo(parallaxImg, 'y', { duration: 0.7, ease: 'power3.out' });
                    const onPointerMove = (event) => {
                        const nx = (event.clientX / window.innerWidth) - 0.5;
                        const ny = (event.clientY / window.innerHeight) - 0.5;
                        xTo(nx * -12);
                        yTo(ny * -8);
                    };
                    loginStage.addEventListener('pointermove', onPointerMove, { passive: true });
                }
            }

            if (loginNav) {
                loginTl.fromTo(
                    loginNav,
                    { autoAlpha: 0, y: -10 },
                    { autoAlpha: 1, y: 0, duration: 0.42, clearProps: 'transform' },
                    0
                );
            }

            if (heroReveals.length) {
                loginTl.fromTo(
                    heroReveals,
                    { autoAlpha: 0, y: 16 },
                    { autoAlpha: 1, y: 0, duration: 0.5, stagger: 0.07, clearProps: 'transform' },
                    0.06
                );
            }

            if (loginCard) {
                loginTl.fromTo(
                    loginCard,
                    { autoAlpha: 0, y: 20 },
                    { autoAlpha: 1, y: 0, duration: 0.54, clearProps: 'transform' },
                    0.12
                );
            }

            if (formItems.length) {
                loginTl.fromTo(
                    formItems,
                    { autoAlpha: 0, y: 10 },
                    { autoAlpha: 1, y: 0, duration: 0.38, stagger: 0.05, clearProps: 'transform' },
                    0.2
                );
            }

            if (loginFooter) {
                loginTl.fromTo(
                    loginFooter,
                    { autoAlpha: 0 },
                    { autoAlpha: 1, duration: 0.4 },
                    0.24
                );
            }
        }

        gsap.utils.toArray('[data-corp-masthead]').forEach((el) => {
            gsap.fromTo(
                el,
                { autoAlpha: 0, y: 12 },
                { autoAlpha: 1, y: 0, duration: 0.48, ease: 'power3.out', clearProps: 'transform' }
            );
        });

        gsap.utils.toArray('[data-corp-section]').forEach((section) => {
            gsap.fromTo(
                section,
                { autoAlpha: 0, y: 18 },
                {
                    autoAlpha: 1,
                    y: 0,
                    duration: 0.55,
                    ease: 'power3.out',
                    clearProps: 'transform',
                    scrollTrigger: {
                        trigger: section,
                        start: 'top 88%',
                        once: true,
                    },
                }
            );
        });

        gsap.utils.toArray('[data-corp-stagger]').forEach((group) => {
            const items = group.querySelectorAll('[data-corp-item]');
            if (!items.length) return;

            gsap.fromTo(
                items,
                { autoAlpha: 0, y: 12 },
                {
                    autoAlpha: 1,
                    y: 0,
                    duration: 0.42,
                    stagger: 0.06,
                    ease: 'power2.out',
                    clearProps: 'transform',
                    scrollTrigger: {
                        trigger: group,
                        start: 'top 90%',
                        once: true,
                    },
                }
            );
        });

        gsap.utils.toArray('[data-corp-bar]').forEach((bar) => {
            gsap.fromTo(
                bar,
                { scaleX: 0, transformOrigin: 'left center' },
                {
                    scaleX: 1,
                    duration: 0.68,
                    ease: 'power2.out',
                    scrollTrigger: {
                        trigger: bar,
                        start: 'top 92%',
                        once: true,
                    },
                }
            );
        });

        return () => {
            gsap.ticker.remove(rafCallback);
            lenisInstance?.destroy();
            lenisInstance = null;
        };
    });
};

const initIndonesianValidation = () => {
    const resolveMessage = (el) => {
        const v = el.validity;
        if (!v || v.valid) return '';
        if (v.valueMissing) return 'Kolom ini wajib diisi.';
        if (v.typeMismatch) {
            if (el.type === 'email') return 'Masukkan alamat email yang valid (contoh: unit@itpln.test).';
            if (el.type === 'url') return 'Masukkan alamat tautan URL yang valid.';
            return 'Format isian pada kolom ini tidak sesuai.';
        }
        if (v.tooShort) return `Isian minimal ${el.minLength} karakter.`;
        if (v.tooLong) return `Isian maksimal ${el.maxLength} karakter.`;
        if (v.rangeUnderflow) return `Nilai minimal adalah ${el.min}.`;
        if (v.rangeOverflow) return `Nilai maksimal adalah ${el.max}.`;
        if (v.stepMismatch) return 'Nilai tidak sesuai dengan kelipatan yang diizinkan.';
        if (v.patternMismatch) return 'Format isian tidak sesuai dengan pola yang diminta.';
        return 'Periksa kembali isian pada kolom ini.';
    };

    document.addEventListener('invalid', (event) => {
        const target = event.target;
        if (!(target instanceof HTMLInputElement || target instanceof HTMLSelectElement || target instanceof HTMLTextAreaElement)) {
            return;
        }
        target.setCustomValidity('');
        const message = resolveMessage(target);
        if (message) {
            target.setCustomValidity(message);
        }
    }, true);

    const clearValidity = (event) => {
        const target = event.target;
        if (target instanceof HTMLInputElement || target instanceof HTMLSelectElement || target instanceof HTMLTextAreaElement) {
            target.setCustomValidity('');
        }
    };

    document.addEventListener('input', clearValidity, true);
    document.addEventListener('change', clearValidity, true);
};

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', () => {
        initIndonesianValidation();
        initCorporateMotion();
    }, { once: true });
} else {
    initIndonesianValidation();
    initCorporateMotion();
}

Alpine.data('themeSwitch', () => ({
    dark: document.documentElement.classList.contains('dark'),
    toggle() {
        this.dark = !this.dark;
        document.documentElement.classList.toggle('dark', this.dark);
        try {
            localStorage.setItem('itpln_theme', this.dark ? 'dark' : 'light');
        } catch (_) {
            // Abaikan jika penyimpanan lokal dibatasi browser.
        }
    },
}));

Alpine.data('loginForm', () => ({
    submitting: false,
    submitTimer: null,
    showPassword: false,
    capsLock: false,
    init() {
        window.addEventListener('pageshow', () => {
            this.submitting = false;
            if (this.submitTimer) {
                window.clearTimeout(this.submitTimer);
                this.submitTimer = null;
            }
        });
    },
    handleSubmit(event) {
        const form = event?.target;
        if (form instanceof HTMLFormElement && !form.checkValidity()) {
            this.submitting = false;
            return;
        }
        this.submitting = true;
        if (this.submitTimer) {
            window.clearTimeout(this.submitTimer);
        }
        this.submitTimer = window.setTimeout(() => {
            this.submitting = false;
        }, 12000);
    },
    checkCapsLock(event) {
        if (event && typeof event.getModifierState === 'function') {
            this.capsLock = event.getModifierState('CapsLock');
        }
    },
}));

Alpine.data('notificationBell', (config = {}) => ({
    open: false,
    unreadCount: Number(config.unreadCount ?? 0),
    items: config.initialItems || [],
    busyIds: [],
    pollUrl: config.pollUrl || '/notifications/poll',
    timer: null,
    init() {
        if (!this.pollUrl) return;
        this.timer = window.setInterval(() => {
            if (document.visibilityState === 'visible') {
                this.refresh();
            }
        }, 12000);
        window.addEventListener('focus', () => this.refresh());
    },
    emitCount() {
        window.dispatchEvent(new CustomEvent('notifications-updated', {
            detail: { unreadCount: this.unreadCount },
        }));
    },
    async refresh() {
        try {
            const res = await window.fetch(this.pollUrl, {
                headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                credentials: 'same-origin',
            });
            if (!res.ok) return;
            const payload = await res.json();
            this.unreadCount = Number(payload.unread_count ?? 0);
            if (Array.isArray(payload.items)) {
                this.items = payload.items;
            }
            this.emitCount();
        } catch (_) {
            // Abaikan gangguan jaringan sementara saat polling latar.
        }
    },
    async markAsRead(item) {
        if (!item || item.requires_action || !item.read_url || this.busyIds.includes(item.id)) {
            return;
        }
        const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
        this.busyIds = [...this.busyIds, item.id];

        try {
            const res = await window.fetch(item.read_url, {
                method: 'POST',
                headers: {
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': csrf,
                    'X-Requested-With': 'XMLHttpRequest',
                },
                credentials: 'same-origin',
            });
            if (res.ok) {
                const data = await res.json();
                this.items = this.items.filter((entry) => entry.id !== item.id);
                this.unreadCount = typeof data.unread_count === 'number'
                    ? data.unread_count
                    : Math.max(0, this.unreadCount - 1);
                this.emitCount();
                if (this.items.length < 8 && this.unreadCount > this.items.length) {
                    this.refresh();
                }
            }
        } catch (_) {
            // Abaikan kegagalan jaringan sementara.
        } finally {
            this.busyIds = this.busyIds.filter((id) => id !== item.id);
        }
    },
    async handleClick(item, fallbackUrl) {
        const target = item.action_url || fallbackUrl || '/notifications';
        const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

        if (!item.requires_action && item.read_url) {
            this.items = this.items.filter((entry) => entry.id !== item.id);
            this.unreadCount = Math.max(0, this.unreadCount - 1);
            this.emitCount();
            try {
                const res = await window.fetch(item.read_url, {
                    method: 'POST',
                    headers: {
                        Accept: 'application/json',
                        'X-CSRF-TOKEN': csrf,
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    credentials: 'same-origin',
                    keepalive: true,
                });
                if (res.ok) {
                    const data = await res.json();
                    if (typeof data.unread_count === 'number') {
                        this.unreadCount = data.unread_count;
                        this.emitCount();
                    }
                }
            } catch (_) {
                // Tetap lanjutkan navigasi bila jaringan lambat.
            }
        }

        window.location.href = target;
    },
}));

Alpine.data('riskWizard', (config = {}) => ({
    currentStep: config.initialStep || 1,
    furthestStep: config.editing ? 4 : Math.max(config.initialStep || 1, 1),
    showAllSteps: Boolean(config.readOnlyPlanning),
    readOnlyPlanning: Boolean(config.readOnlyPlanning),
    editing: Boolean(config.editing),
    objectivesCatalog: config.objectivesCatalog || [],
    ssCatalog: config.ssCatalog || {},

    // RR-1: SS 01..SS 08 -> SK berjenjang -> 2C teks bebas -> 2D teks bebas RKA -> RACI
    ssCode: config.values?.ssCode || 'SS 01',
    skCode: config.values?.skCode || '',
    selectedObjectiveId: String(config.values?.riskObjectiveId ?? ''),
    objectiveName: config.values?.objective ?? '',
    objectiveCode: config.values?.objectiveCode ?? '',
    kpiIndicator: config.values?.kpiIndicator ?? '',
    kpiHint: '',
    kpiDirty: Boolean(config.values?.kpiIndicator),
    workProgram: config.values?.workProgram ?? '',
    eventText: config.values?.event ?? '',
    causeText: config.values?.cause ?? '',
    impactText: config.values?.impactDesc ?? '',
    sourceVal: config.values?.source || 'Internal',
    ownerVal: config.values?.owner ?? '',
    relatedUnitVal: config.values?.relatedUnit || 'Internal Unit Sendiri',
    raciR: config.values?.raciR ?? '',
    raciA: config.values?.raciA ?? '',
    raciC: config.values?.raciC ?? '',
    raciI: config.values?.raciI ?? '',
    categoryIdVal: String(config.values?.riskCategoryId ?? ''),

    // RR-2 Analisis, Kontrol, Residual, Perlakuan (E.1), & Skor Risk After Mitigation
    li: Number(config.values?.li ?? 3),
    ii: Number(config.values?.ii ?? 3),
    controlAvailability: config.values?.controlAvailability || 'Ada (Formal)',
    controlAdequacy: config.values?.controlAdequacy || 'Memadai',
    controlExecution: Number(config.values?.controlExecution ?? 100),
    lr: Number(config.values?.lr ?? 3),
    ir: Number(config.values?.ir ?? 3),
    option: config.values?.option || 'Reducing',
    actionSummary: config.values?.action ?? '',
    picVal: config.values?.pic || '',
    startDate: config.values?.startDate || '',
    dueDate: config.values?.dueDate || '',
    monitoringMedia: config.values?.monitoringMedia || 'Rapat Evaluasi Triwulan & Laporan Unit',
    monitoringFrequency: config.values?.monitoringFrequency || 'Triwulan',
    status: config.values?.status || 'Belum Dilaksanakan',
    lt: Number(config.values?.lt ?? 2),
    it: Number(config.values?.it ?? 2),

    actionItems: (config.values?.actionItems && config.values.actionItems.length)
        ? config.values.actionItems
        : [{ id: null, description: '' }],

    serverErrors: config.serverErrors || {},
    appetiteMatrix: config.appetiteMatrix || {},
    matrixCodes: config.matrixCodes || {},
    fieldErrors: {},
    stepError: '',
    saving: false,

    init() {
        if (!this.ssCode && this.objectivesCatalog.length > 0) {
            this.ssCode = this.objectivesCatalog[0].ss_code || 'SS 01';
        }
        const matchingSk = this.skOptions();
        if (!this.skCode && matchingSk.length > 0) {
            this.skCode = matchingSk[0].sk_code;
        }
        this.syncSelectedSk(false);
        this.syncAutoSkipResidual();

        this.$watch('li', () => this.syncAutoSkipResidual());
        this.$watch('ii', () => this.syncAutoSkipResidual());
        this.$watch('currentStep', () => {
            this.$nextTick(() => ScrollTrigger.refresh());
        });
        this.$watch('showAllSteps', () => {
            this.$nextTick(() => ScrollTrigger.refresh());
        });
    },

    skOptions() {
        const list = this.objectivesCatalog.filter((o) => !this.ssCode || o.ss_code === this.ssCode);
        return list.length > 0 ? list : this.objectivesCatalog;
    },

    onSsChange() {
        const list = this.skOptions();
        if (list.length > 0) {
            this.skCode = list[0].sk_code;
        } else {
            this.skCode = '';
        }
        this.syncSelectedSk(true);
        this.clearError('ss_code');
    },

    syncSelectedSk(allowHintPrefill = false) {
        const found = this.objectivesCatalog.find((o) => o.sk_code === this.skCode)
            || this.objectivesCatalog.find((o) => String(o.id) === String(this.selectedObjectiveId));
        if (!found) {
            this.objectiveCode = this.skCode;
            this.objectiveName = this.ssCatalog[this.ssCode] || '';
            this.kpiHint = '';
            return;
        }
        this.selectedObjectiveId = String(found.id);
        this.ssCode = found.ss_code || this.ssCode;
        this.skCode = found.sk_code || found.code || this.skCode;
        this.objectiveCode = this.skCode;
        this.objectiveName = found.name || '';
        this.kpiHint = found.kpi_indicator || '';
        if (allowHintPrefill && !this.kpiDirty && !String(this.kpiIndicator || '').trim() && found.kpi_indicator) {
            this.kpiIndicator = found.kpi_indicator;
        }
        this.clearError('sk_code');
        this.clearError('objective');
    },

    applyKpiHint() {
        if (this.kpiHint) {
            this.kpiIndicator = this.kpiHint;
            this.kpiDirty = true;
            this.clearError('kpi_indicator');
        }
    },

    isAcceptOption() {
        return ['Accepting', 'Terima'].includes(this.option);
    },

    formatDateId(iso) {
        if (!iso || !/^\d{4}-\d{2}-\d{2}$/.test(iso)) return '-';
        const [y, m, d] = iso.split('-');
        return `${d}/${m}/${y}`;
    },

    requiresResidual() {
        return this.isOutsideAppetite(this.li, this.ii);
    },

    syncAutoSkipResidual() {
        if (!this.requiresResidual()) {
            this.lr = this.li;
            this.ir = this.ii;
            if (this.lt > this.lr) this.lt = this.lr;
            if (this.it > this.ir) this.it = this.ir;
        }
    },

    effectiveLr() {
        return this.requiresResidual() ? Number(this.lr) : Number(this.li);
    },

    effectiveIr() {
        return this.requiresResidual() ? Number(this.ir) : Number(this.ii);
    },

    controlStatusLabel() {
        if (this.controlAvailability === 'Tidak Ada' || Number(this.controlExecution) === 0) {
            return 'Tidak Dijalankan / Belum Dijalankan';
        }
        return `Dijalankan (${Number(this.controlExecution)}%)`;
    },

    onControlAvailabilityChange() {
        this.clearError('control_availability');
        if (this.controlAvailability === 'Tidak Ada') {
            this.controlExecution = 0;
            this.controlAdequacy = 'Belum Memadai';
        }
    },

    addActionItem() {
        this.actionItems.push({ id: null, description: '' });
    },

    removeActionItem(idx) {
        if (this.actionItems.length > 1) {
            this.actionItems.splice(idx, 1);
        } else {
            this.actionItems[0].description = '';
        }
    },

    updateOption(nextOption) {
        this.option = nextOption;
        this.clearError('option');
        if (this.isAcceptOption()) {
            ['action', 'pic', 'due'].forEach((n) => this.clearError(n));
            this.lt = this.effectiveLr();
            this.it = this.effectiveIr();
        }
    },

    stageCoords() {
        const base = [
            { key: 'inh', l: Number(this.li), i: Number(this.ii) },
            { key: 'res', l: this.effectiveLr(), i: this.effectiveIr() },
            { key: 'tgt', l: Number(this.lt), i: Number(this.it) },
        ];
        const cellCenter = (l, i) => ({
            x: (Math.min(5, Math.max(1, i)) - 0.5) * 100,
            y: (5 - Math.min(5, Math.max(1, l)) + 0.5) * 100,
        });

        const grouped = {};
        base.forEach((pt) => {
            const k = `${pt.l}_${pt.i}`;
            grouped[k] = grouped[k] || [];
            grouped[k].push(pt.key);
        });

        const offsets = {
            1: [[0, 0]],
            2: [[-18, -12], [18, 12]],
            3: [[-22, -14], [0, 0], [22, 14]],
        };

        const out = {};
        base.forEach((pt) => {
            const c = cellCenter(pt.l, pt.i);
            const bucket = grouped[`${pt.l}_${pt.i}`];
            const idx = bucket.indexOf(pt.key);
            const [dx, dy] = offsets[bucket.length][idx] || [0, 0];
            out[pt.key] = { x: c.x + dx, y: c.y + dy, l: pt.l, i: pt.i, score: pt.l * pt.i };
        });

        return out;
    },

    arrowSegment(fromKey, toKey) {
        const pts = this.stageCoords();
        const a = pts[fromKey];
        const b = pts[toKey];
        if (!a || !b) return { x1: 0, y1: 0, x2: 0, y2: 0, visible: false };
        const dx = b.x - a.x;
        const dy = b.y - a.y;
        const dist = Math.hypot(dx, dy);
        if (dist < 6) {
            return { x1: a.x, y1: a.y, x2: b.x, y2: b.y, visible: false };
        }
        const padStart = 15;
        const padEnd = 18;
        if (dist <= padStart + padEnd) {
            return { x1: a.x, y1: a.y, x2: b.x, y2: b.y, visible: true };
        }
        const ux = dx / dist;
        const uy = dy / dist;
        return {
            x1: a.x + ux * padStart,
            y1: a.y + uy * padStart,
            x2: b.x - ux * padEnd,
            y2: b.y - uy * padEnd,
            visible: true,
        };
    },

    response(score) {
        if (score <= 4) return 'Monitoring rutin dan kelola melalui prosedur (SOP) yang berlaku.';
        if (score <= 9) return 'Tentukan tanggung jawab manajemen dan jadwal pemantauan spesifik.';
        if (score <= 15) return 'Eskalasi kepada manajemen senior dan wajib siapkan tindakan mitigasi.';
        return 'Tindakan segera wajib dilakukan sesuai protokol darurat/prioritas.';
    },

    level(score) {
        if (score <= 4) return 'Rendah';
        if (score <= 9) return 'Moderat';
        if (score <= 15) return 'Tinggi';
        return 'Ekstrem';
    },

    levelBadgeStyle(score) {
        if (score <= 4) return 'background-color:#dcfce7;color:#14532d;border-color:#86efac;';
        if (score <= 9) return 'background-color:#fef9c3;color:#422006;border-color:#fde047;';
        if (score <= 15) return 'background-color:#ffedd5;color:#7c2d12;border-color:#fdba74;';
        return 'background-color:#fee2e2;color:#7f1d1d;border-color:#fca5a5;';
    },

    matrixCode(likelihood, impact) {
        return this.matrixCodes[likelihood]?.[impact] || 'H';
    },

    appetiteLevel(likelihood, impact) {
        return this.appetiteMatrix[likelihood]?.[impact] || 'Ekstrem';
    },

    isOutsideAppetite(likelihood, impact) {
        return ['Tinggi', 'Ekstrem'].includes(this.appetiteLevel(likelihood, impact));
    },

    appetiteBadgeStyle(likelihood, impact) {
        if (!this.isOutsideAppetite(likelihood, impact)) {
            return 'background-color:#dcfce7;color:#14532d;border-color:#86efac;';
        }
        return this.appetiteLevel(likelihood, impact) === 'Ekstrem'
            ? 'background-color:#fee2e2;color:#7f1d1d;border-color:#fca5a5;'
            : 'background-color:#ffedd5;color:#7c2d12;border-color:#fdba74;';
    },

    errorFor(name) {
        return this.fieldErrors[name] || this.serverErrors[name]?.[0] || '';
    },

    clearError(name) {
        delete this.fieldErrors[name];
        delete this.serverErrors[name];
    },

    canGoTo(step) {
        return this.showAllSteps || step <= this.furthestStep;
    },

    goTo(step) {
        if (this.canGoTo(step)) {
            this.currentStep = step;
            this.stepError = '';
        }
    },

    validateStep(step, advance = true) {
        const stepElement = this.$root.querySelector(`[data-step="${step}"]`);
        if (!stepElement) {
            this.stepError = 'Bagian formulir tidak ditemukan. Muat ulang halaman.';
            return false;
        }

        this.stepError = '';
        const invalidFields = Array.from(stepElement.querySelectorAll('[required]'))
            .filter((field) => !field.disabled && field.offsetParent !== null && (!String(field.value).trim() || !field.checkValidity()));

        if (invalidFields.length > 0) {
            invalidFields.forEach((field) => {
                const key = field.name.startsWith('mitigation_actions') ? 'action' : field.name;
                this.fieldErrors[key] = !String(field.value).trim()
                    ? 'Kolom bertanda bintang (*) ini wajib diisi.'
                    : 'Periksa kembali format isian pada kolom ini.';
            });
            invalidFields[0].focus();
            return false;
        }

        if (step === 2 && this.requiresResidual() && (this.lr > this.li || this.ir > this.ii)) {
            if (this.lr > this.li) {
                this.fieldErrors.lr = 'Likelihood residual tidak boleh lebih besar dari likelihood inherent.';
            }
            if (this.ir > this.ii) {
                this.fieldErrors.ir = 'Impact residual tidak boleh lebih besar dari impact inherent.';
            }
            stepElement.querySelector(this.lr > this.li ? '[name="lr"]' : '[name="ir"]')?.focus();
            return false;
        }

        if (step === 3) {
            if (!this.isAcceptOption()) {
                const hasActionList = this.actionItems.some((item) => String(item.description || '').trim() !== '');
                const hasSummary = String(this.actionSummary || '').trim() !== '';
                if (!hasActionList && !hasSummary) {
                    this.fieldErrors.action = 'Isi rencana perlakuan atau tambahkan minimal satu butir tindakan mitigasi.';
                    return false;
                }
            }
            if (this.startDate && this.dueDate && this.dueDate < this.startDate) {
                this.fieldErrors.due = 'Target waktu selesai harus sama atau setelah tanggal mulai.';
                stepElement.querySelector('[name="due"]')?.focus();
                return false;
            }
        }

        if (step === 4 && (this.lt > this.effectiveLr() || this.it > this.effectiveIr())) {
            if (this.lt > this.effectiveLr()) {
                this.fieldErrors.lt = 'Target likelihood tidak boleh lebih besar dari likelihood residual.';
            }
            if (this.it > this.effectiveIr()) {
                this.fieldErrors.it = 'Target impact tidak boleh lebih besar dari impact residual.';
            }
            stepElement.querySelector(this.lt > this.effectiveLr() ? '[name="lt"]' : '[name="it"]')?.focus();
            return false;
        }

        Array.from(stepElement.querySelectorAll('[name]')).forEach(({ name }) => this.clearError(name));
        if (advance) {
            this.syncAutoSkipResidual();
            this.furthestStep = Math.max(this.furthestStep, Math.min(step + 1, 4));
            this.currentStep = Math.min(step + 1, 4);
        }

        return true;
    },

    back() {
        this.stepError = '';
        this.currentStep = Math.max(this.currentStep - 1, 1);
    },

    submitRisk() {
        if (this.readOnlyPlanning) {
            return;
        }
        this.syncAutoSkipResidual();

        if (this.showAllSteps) {
            for (let s = 1; s <= 4; s++) {
                if (!this.validateStep(s, false)) {
                    this.currentStep = s;
                    return;
                }
            }
        } else if (this.currentStep !== 4 || !this.validateStep(4, false)) {
            return;
        }

        this.saving = true;
        this.$nextTick(() => this.$root.submit());
    },
}));

Alpine.data('riskToast', () => ({
    visible: true,
    init() {
        window.setTimeout(() => {
            this.visible = false;
        }, 5500);
    },
}));

Alpine.start();

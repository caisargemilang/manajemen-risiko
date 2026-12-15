import './bootstrap';
import Alpine from 'alpinejs';
import { gsap } from 'gsap';
import { ScrollTrigger } from 'gsap/ScrollTrigger';

window.Alpine = Alpine;
gsap.registerPlugin(ScrollTrigger);

const initCorporateMotion = () => {
    const mm = gsap.matchMedia();

    mm.add('(prefers-reduced-motion: no-preference)', () => {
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
            const parallaxImg = loginStage.querySelector('[data-login-parallax]');
            if (parallaxImg && window.matchMedia('(hover: hover) and (pointer: fine)').matches) {
                const xTo = gsap.quickTo(parallaxImg, 'x', { duration: 0.7, ease: 'power3.out' });
                const yTo = gsap.quickTo(parallaxImg, 'y', { duration: 0.7, ease: 'power3.out' });
                const onPointerMove = (event) => {
                    const nx = (event.clientX / window.innerWidth) - 0.5;
                    const ny = (event.clientY / window.innerHeight) - 0.5;
                    xTo(nx * -10);
                    yTo(ny * -6);
                };
                loginStage.addEventListener('pointermove', onPointerMove, { passive: true });
            }
        }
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

const initCrossTabMutationSync = () => {
    if (document.body?.dataset?.mutationOk !== '1') return;
    const stamp = String(Date.now());
    try {
        localStorage.setItem('itpln_risk_data_version', stamp);
    } catch (_) {
        // Abaikan jika penyimpanan lokal dibatasi browser.
    }
    try {
        if (typeof window.BroadcastChannel === 'function') {
            const channel = new window.BroadcastChannel('itpln-risk-sync');
            channel.postMessage({ type: 'mutated', at: stamp });
            channel.close();
        }
    } catch (_) {
        // Abaikan jika BroadcastChannel tidak didukung.
    }
};

let lastCsrfSyncAt = Date.now();

const applyCsrfTokenToDom = (token) => {
    if (!token || typeof token !== 'string') return;
    const meta = document.querySelector('meta[name="csrf-token"]');
    if (meta) {
        meta.setAttribute('content', token);
    }
    document.querySelectorAll('input[name="_token"]').forEach((input) => {
        if (input instanceof HTMLInputElement) {
            input.value = token;
        }
    });
    if (window.axios?.defaults?.headers?.common) {
        window.axios.defaults.headers.common['X-CSRF-TOKEN'] = token;
    }
};

const refreshPageCsrfTokens = async (timeoutMs = 6000) => {
    const controller = typeof AbortController === 'function' ? new AbortController() : null;
    const timer = controller ? window.setTimeout(() => controller.abort(), timeoutMs) : null;
    try {
        const res = await window.fetch(`/csrf-token?_ts=${Date.now()}`, {
            headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            credentials: 'same-origin',
            cache: 'no-store',
            signal: controller ? controller.signal : undefined,
        });
        if (!res.ok) return false;
        const data = await res.json();
        if (data?.token) {
            applyCsrfTokenToDom(data.token);
            lastCsrfSyncAt = Date.now();
            return true;
        }
    } catch (_) {
        // Biarkan token yang ada bila jaringan sedang lambat.
    } finally {
        if (timer) window.clearTimeout(timer);
    }
    return false;
};

const initCsrfTokenSync = () => {
    const syncIfNeeded = (force = false) => {
        if (!force && Date.now() - lastCsrfSyncAt < 15000) return;
        if (document.visibilityState === 'hidden') return;
        refreshPageCsrfTokens();
    };

    window.addEventListener('pageshow', (event) => {
        if (event.persisted || Date.now() - lastCsrfSyncAt > 5000) {
            syncIfNeeded(true);
        }
    });

    document.addEventListener('visibilitychange', () => {
        if (document.visibilityState === 'visible') {
            syncIfNeeded(true);
        }
    });

    window.addEventListener('focus', () => {
        syncIfNeeded(false);
    });

    window.setInterval(() => {
        if (document.visibilityState === 'visible') {
            syncIfNeeded(true);
        }
    }, 600000);
};

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', () => {
        initIndonesianValidation();
        initCorporateMotion();
        initCrossTabMutationSync();
        initCsrfTokenSync();
    }, { once: true });
} else {
    initIndonesianValidation();
    initCorporateMotion();
    initCrossTabMutationSync();
    initCsrfTokenSync();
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
    clientError: '',
    init() {
        window.addEventListener('pageshow', (event) => {
            this.submitting = false;
            if (this.submitTimer) {
                window.clearTimeout(this.submitTimer);
                this.submitTimer = null;
            }
            if (event.persisted) {
                refreshPageCsrfTokens(5000);
            }
        });
    },
    async handleSubmit(event) {
        const form = event?.target;
        if (!(form instanceof HTMLFormElement)) {
            return;
        }
        if (this.submitting) {
            event.preventDefault();
            return;
        }
        if (!form.checkValidity()) {
            this.submitting = false;
            return;
        }
        event.preventDefault();
        this.submitting = true;
        this.clientError = '';
        if (this.submitTimer) {
            window.clearTimeout(this.submitTimer);
        }
        this.submitTimer = window.setTimeout(() => {
            this.submitting = false;
        }, 18000);

        const postLogin = async () => window.fetch(form.action, {
            method: 'POST',
            body: new FormData(form),
            headers: {
                Accept: 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
            },
            credentials: 'same-origin',
            cache: 'no-store',
        });

        try {
            let res = await postLogin();

            // Retry internal sekali secara transparan bila sesi/token CSRF halaman login baru saja berotasi (HTTP 419)
            if (res.status === 419) {
                let freshToken = '';
                try {
                    const expiredPayload = await res.json();
                    freshToken = typeof expiredPayload?.token === 'string' ? expiredPayload.token : '';
                } catch (_) {
                    freshToken = '';
                }
                if (freshToken) {
                    applyCsrfTokenToDom(freshToken);
                    lastCsrfSyncAt = Date.now();
                } else {
                    await refreshPageCsrfTokens(5000);
                }
                res = await postLogin();
            }

            if (res.ok) {
                let data = null;
                try {
                    data = await res.json();
                } catch (_) {
                    data = null;
                }
                window.location.assign(data?.redirect || '/dashboard');
                return;
            }

            if (res.status === 422) {
                let data = null;
                try {
                    data = await res.json();
                } catch (_) {
                    data = null;
                }
                const firstFieldErrors = data?.errors ? Object.values(data.errors)[0] : null;
                this.clientError = (Array.isArray(firstFieldErrors) && firstFieldErrors[0])
                    || data?.message
                    || 'Email atau kata sandi tidak sesuai dengan catatan sistem.';
                this.submitting = false;
                if (this.submitTimer) {
                    window.clearTimeout(this.submitTimer);
                    this.submitTimer = null;
                }
                return;
            }

            if (res.status === 419) {
                await refreshPageCsrfTokens(5000);
                this.clientError = 'Sesi halaman telah berakhir. Formulir telah disegarkan, silakan ulangi masuk kembali.';
                this.submitting = false;
                if (this.submitTimer) {
                    window.clearTimeout(this.submitTimer);
                    this.submitTimer = null;
                }
                return;
            }

            form.submit();
        } catch (_) {
            await refreshPageCsrfTokens(3000);
            form.submit();
        }
    },
    checkCapsLock(event) {
        if (event && typeof event.getModifierState === 'function') {
            this.capsLock = event.getModifierState('CapsLock');
        }
    },
}));

Alpine.data('dashboardFreshness', (config = {}) => ({
    url: config.url || '',
    signature: String(config.signature || ''),
    lastUpdatedAt: config.initialCheckedAt || '',
    staleNotice: false,
    navigating: false,
    checking: false,
    lastCheckAt: Date.now(),
    timer: null,
    controller: null,
    channel: null,
    init() {
        if (!this.url || !this.signature) return;

        const stopSync = () => this.stop();
        window.addEventListener('beforeunload', stopSync);
        window.addEventListener('pagehide', stopSync);
        document.addEventListener('pointerdown', (event) => {
            if (event.target instanceof Element && event.target.closest('form[action*="/logout"]')) {
                this.stop();
            }
        }, true);
        document.addEventListener('submit', (event) => {
            if (!event.defaultPrevented) {
                this.stop();
            }
        });

        window.addEventListener('pageshow', (event) => {
            if (event.persisted) {
                this.navigating = false;
                this.check(true);
            }
        });

        document.addEventListener('visibilitychange', () => {
            if (document.visibilityState === 'visible' && !this.navigating) {
                this.check(true);
            }
        });

        window.addEventListener('focus', () => {
            if (document.visibilityState === 'visible' && !this.navigating) {
                this.check(true);
            }
        });

        const checkOnResumeActivity = () => {
            if (!this.navigating && document.visibilityState === 'visible' && Date.now() - this.lastCheckAt > 10000) {
                this.check(true);
            }
        };
        window.addEventListener('pointerdown', checkOnResumeActivity, { passive: true });
        window.addEventListener('keydown', checkOnResumeActivity, { passive: true });

        window.addEventListener('storage', (event) => {
            if (event.key === 'itpln_risk_data_version' && !this.navigating) {
                this.check(true);
            }
        });

        try {
            if (typeof window.BroadcastChannel === 'function') {
                this.channel = new window.BroadcastChannel('itpln-risk-sync');
                this.channel.onmessage = () => {
                    if (!this.navigating) {
                        this.check(true);
                    }
                };
            }
        } catch (_) {
            // Abaikan jika BroadcastChannel tidak didukung.
        }

        this.timer = window.setInterval(() => {
            if (!this.navigating && document.visibilityState === 'visible') {
                this.check(false);
            }
        }, 15000);
    },
    stop() {
        this.navigating = true;
        if (this.timer) {
            window.clearInterval(this.timer);
            this.timer = null;
        }
        if (this.controller) {
            this.controller.abort();
            this.controller = null;
        }
        if (this.channel) {
            try {
                this.channel.close();
            } catch (_) {
                // Abaikan error saat menutup kanal.
            }
            this.channel = null;
        }
    },
    isUserInteracting() {
        const active = document.activeElement;
        if (active && ['INPUT', 'TEXTAREA', 'SELECT'].includes(active.tagName)) {
            return true;
        }
        return Boolean(document.querySelector('#main-content details[open]'));
    },
    reloadNow(nextSignature = '') {
        try {
            sessionStorage.setItem('itpln_dash_reload_guard', JSON.stringify({
                sig: nextSignature || this.signature,
                at: Date.now(),
            }));
        } catch (_) {
            // Abaikan jika sessionStorage dibatasi.
        }
        this.stop();
        window.location.reload();
    },
    async manualRefresh() {
        if (this.staleNotice) {
            this.reloadNow();
            return;
        }
        await this.check(true, true);
    },
    async check(force = false, allowReloadEvenIfInteracting = false) {
        if (this.navigating || this.checking || !this.url) return;
        const now = Date.now();
        if (!force && now - this.lastCheckAt < 1500) return;

        this.lastCheckAt = now;
        this.checking = true;
        try {
            if (this.controller) {
                this.controller.abort();
            }
            this.controller = new AbortController();
            const sep = this.url.includes('?') ? '&' : '?';
            const res = await window.fetch(`${this.url}${sep}_ts=${Date.now()}`, {
                headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                credentials: 'same-origin',
                cache: 'no-store',
                signal: this.controller.signal,
            });
            if (res.status === 401 || res.status === 419 || res.redirected) {
                this.stop();
                return;
            }
            if (!res.ok) return;

            const payload = await res.json();
            if (this.navigating || !payload?.signature) return;

            if (payload.checked_at) {
                this.lastUpdatedAt = payload.checked_at;
            }

            if (payload.signature !== this.signature) {
                let recentlyReloaded = false;
                try {
                    const guard = JSON.parse(sessionStorage.getItem('itpln_dash_reload_guard') || 'null');
                    recentlyReloaded = Boolean(guard && guard.sig === payload.signature && Date.now() - Number(guard.at || 0) < 10000);
                } catch (_) {
                    recentlyReloaded = false;
                }

                if (!allowReloadEvenIfInteracting && (recentlyReloaded || this.isUserInteracting())) {
                    this.staleNotice = true;
                } else {
                    this.reloadNow(payload.signature);
                }
            }
        } catch (_) {
            // Abaikan pembatalan atau gangguan jaringan sementara.
        } finally {
            this.checking = false;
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
    controller: null,
    navigating: false,
    init() {
        if (!this.pollUrl) return;
        const pausePolling = () => this.stopPolling();
        window.addEventListener('beforeunload', pausePolling);
        window.addEventListener('pagehide', pausePolling);
        document.addEventListener('pointerdown', (event) => {
            if (event.target instanceof Element && event.target.closest('form[action*="/logout"]')) {
                this.stopPolling();
            }
        }, true);
        document.addEventListener('submit', (event) => {
            if (!event.defaultPrevented) {
                this.stopPolling();
            }
        });

        this.timer = window.setInterval(() => {
            if (!this.navigating && document.visibilityState === 'visible') {
                this.refresh();
            }
        }, 20000);
    },
    stopPolling() {
        this.navigating = true;
        if (this.timer) {
            window.clearInterval(this.timer);
            this.timer = null;
        }
        if (this.controller) {
            this.controller.abort();
            this.controller = null;
        }
    },
    emitCount() {
        window.dispatchEvent(new CustomEvent('notifications-updated', {
            detail: { unreadCount: this.unreadCount },
        }));
    },
    async refresh() {
        if (this.navigating) return;
        try {
            if (this.controller) {
                this.controller.abort();
            }
            this.controller = new AbortController();
            const res = await window.fetch(this.pollUrl, {
                headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                credentials: 'same-origin',
                signal: this.controller.signal,
            });
            if (res.status === 401 || res.status === 419) {
                this.stopPolling();
                return;
            }
            if (!res.ok) return;
            const payload = await res.json();
            if (this.navigating) return;
            this.unreadCount = Number(payload.unread_count ?? 0);
            if (Array.isArray(payload.items)) {
                this.items = payload.items;
            }
            this.emitCount();
        } catch (_) {
            // Abaikan pembatalan atau gangguan jaringan sementara saat polling latar.
        }
    },
    async markAsRead(item) {
        if (!item || item.requires_action || !item.read_url || this.busyIds.includes(item.id)) {
            return;
        }
        const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
        const prevItems = [...this.items];
        const prevCount = this.unreadCount;

        // Pembaruan optimistik seketika agar pengguna tidak tertahan di status "Menandai..."
        this.busyIds = [...this.busyIds, item.id];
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
                if (this.items.length < 8 && this.unreadCount > this.items.length) {
                    this.refresh();
                }
            } else {
                this.items = prevItems;
                this.unreadCount = prevCount;
                this.emitCount();
            }
        } catch (_) {
            this.items = prevItems;
            this.unreadCount = prevCount;
            this.emitCount();
        } finally {
            this.busyIds = this.busyIds.filter((id) => id !== item.id);
        }
    },
    async handleClick(item, fallbackUrl) {
        const target = item.action_url || fallbackUrl || '/posts';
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

const validateEvidenceInputElement = (fileInput) => {
    if (!(fileInput instanceof HTMLInputElement) || !fileInput.files || fileInput.files.length === 0) {
        return '';
    }
    const file = fileInput.files[0];
    const maxBytes = 2 * 1024 * 1024;
    const allowed = ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'jpg', 'jpeg', 'png'];
    const parts = String(file.name || '').split('.');
    const ext = parts.length > 1 ? parts.pop().toLowerCase() : '';

    if (!ext || !allowed.includes(ext)) {
        return 'Berkas bukti dokumen harus berformat: pdf, doc, docx, xls, xlsx, jpg, jpeg, png. Ukuran maksimal 2 MB.';
    }
    if (file.size <= 0) {
        return 'Berkas bukti dokumen kosong (0 byte). Unggah berkas yang berisi data valid.';
    }
    if (file.size > maxBytes) {
        return 'Ukuran berkas bukti dokumen melebihi batas maksimal 2 MB. Format yang diterima: pdf, doc, docx, xls, xlsx, jpg, jpeg, png.';
    }

    return '';
};

const validateEvidenceUrlValue = (rawValue) => {
    const val = String(rawValue ?? '').trim();
    if (!val) {
        return '';
    }
    if (val.length > 1000) {
        return 'Panjang tautan bukti dokumen maksimal 1000 karakter.';
    }
    try {
        const parsed = new URL(val);
        const validScheme = parsed.protocol === 'http:' || parsed.protocol === 'https:';
        const validHost = Boolean(parsed.hostname) && parsed.hostname.includes('.');
        if (!validScheme || !validHost) {
            return 'Format tautan bukti dokumen tidak valid. Gunakan URL lengkap yang diawali http:// atau https:// (misalnya tautan Google Drive).';
        }
        return '';
    } catch (_) {
        return 'Format tautan bukti dokumen tidak valid. Gunakan URL lengkap yang diawali http:// atau https:// (misalnya tautan Google Drive).';
    }
};

Alpine.data('monitoringForm', (config = {}) => ({
    errorMsg: config.initialError || '',
    checkFile(event) {
        const input = event?.target;
        const msg = validateEvidenceInputElement(input);
        this.errorMsg = msg;
        if (msg) {
            if (input instanceof HTMLInputElement) {
                input.value = '';
            }
            window.dispatchEvent(new CustomEvent('monitoring-client-error', { detail: msg }));
        }
    },
    checkUrl(event) {
        const msg = validateEvidenceUrlValue(event?.target?.value);
        this.errorMsg = msg;
        if (msg) {
            window.dispatchEvent(new CustomEvent('monitoring-client-error', { detail: msg }));
        }
    },
    validateBeforeSubmit(event) {
        const form = event?.target;
        if (!(form instanceof HTMLFormElement)) return;
        const fileInputs = Array.from(form.querySelectorAll('input[type="file"]'));
        for (const input of fileInputs) {
            const msg = validateEvidenceInputElement(input);
            if (msg) {
                event.preventDefault();
                this.errorMsg = msg;
                window.dispatchEvent(new CustomEvent('monitoring-client-error', { detail: msg }));
                input.focus();
                return;
            }
        }
        const urlInputs = Array.from(form.querySelectorAll('input[name="evidence_url"], input[name$="[evidence_url]"]'));
        for (const input of urlInputs) {
            const msg = validateEvidenceUrlValue(input.value);
            if (msg) {
                event.preventDefault();
                this.errorMsg = msg;
                window.dispatchEvent(new CustomEvent('monitoring-client-error', { detail: msg }));
                input.focus();
                return;
            }
        }
        this.errorMsg = '';
        window.dispatchEvent(new CustomEvent('monitoring-client-error', { detail: '' }));
    },
}));

const parseRiskWizardConfig = (configOrId) => {
    if (typeof configOrId === 'string') {
        const el = document.getElementById(configOrId);
        if (el && el.textContent) {
            try {
                return JSON.parse(el.textContent) || {};
            } catch (_) {
                return {};
            }
        }
        return {};
    }
    return configOrId && typeof configOrId === 'object' ? configOrId : {};
};

Alpine.data('riskWizard', (configOrId = {}) => {
    const config = parseRiskWizardConfig(configOrId);

    return {
    cleanDefaults: config.cleanDefaults || config.values || {},
    currentStep: config.initialStep || 1,
    furthestStep: config.editing ? 4 : Math.max(config.initialStep || 1, 1),
    showAllSteps: Boolean(config.readOnlyPlanning),
    readOnlyPlanning: Boolean(config.readOnlyPlanning),
    editing: Boolean(config.editing),
    objectivesCatalog: config.objectivesCatalog || [],
    unitTotalSkBySs: config.unitTotalSkBySs || {},
    ssCatalog: config.ssCatalog || {},
    ssShortCatalog: config.ssShortCatalog || {},
    ssKpiCatalog: config.ssKpiCatalog || {},

    // RR-1: Matriks RACI -> Unit -> SS-01..SS-08 -> SK unit berjenjang -> 2C saran/bebas -> 2D RKA
    ssCode: config.values?.ssCode || 'SS-01',
    skCode: config.values?.skCode || '',
    selectedObjectiveId: String(config.values?.riskObjectiveId ?? ''),
    objectiveName: config.values?.objective ?? '',
    objectiveCode: config.values?.objectiveCode ?? '',
    kpiIndicator: config.values?.kpiIndicator ?? '',
    kpiSelectVal: '',
    kpiSuggestion: '',
    kpiHint: '',
    kpiDirty: Boolean(config.values?.kpiIndicator),
    workProgram: config.values?.workProgram ?? '',
    workProgramHint: '',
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

    // RR-2 Analisis, Kontrol, Residual, Perlakuan (E.1), Evidence (2 MB / Link), & Skor Risk After Mitigation
    li: Number(config.values?.li ?? 3),
    ii: Number(config.values?.ii ?? 3),
    controlAvailability: config.values?.controlAvailability || 'Ada (Formal)',
    controlAdequacy: config.values?.controlAdequacy || 'Memadai',
    controlExecution: Number(config.values?.controlExecution ?? 100),
    controlText: config.values?.control ?? '',
    lr: Number(config.values?.lr ?? 3),
    ir: Number(config.values?.ir ?? 3),
    option: config.values?.option || 'Reducing',
    actionSummary: config.values?.action ?? '',
    picVal: config.values?.pic || '',
    startDate: config.values?.startDate || '',
    startDateDisplay: config.values?.startDateDisplay ?? (config.values?.startDate ? config.values.startDate.split('-').reverse().join('/') : ''),
    dueDate: config.values?.dueDate || '',
    dueDateDisplay: config.values?.dueDateDisplay ?? (config.values?.dueDate ? config.values.dueDate.split('-').reverse().join('/') : ''),
    monitoringMedia: config.values?.monitoringMedia || 'Rapat Evaluasi Triwulan & Laporan Unit',
    monitoringFrequency: config.values?.monitoringFrequency || 'Triwulan',
    status: config.values?.status || 'Belum Dilaksanakan',
    evidenceLabel: config.values?.evidenceLabel ?? '',
    evidenceUrl: config.values?.evidenceUrl ?? '',
    lt: Number(config.values?.lt ?? 2),
    it: Number(config.values?.it ?? 2),
    approvedByName: config.values?.approvedByName ?? '',
    approvedAt: config.values?.approvedAt ?? '',
    approvedAtDisplay: config.values?.approvedAtDisplay ?? (config.values?.approvedAt ? config.values.approvedAt.split('-').reverse().join('/') : ''),

    actionItems: (config.values?.actionItems && config.values.actionItems.length)
        ? config.values.actionItems.map((item) => ({ id: item?.id ?? null, description: item?.description ?? '' }))
        : [{ id: null, description: '' }],

    serverErrors: config.serverErrors || {},
    appetiteMatrix: config.appetiteMatrix || {},
    matrixCodes: config.matrixCodes || {},
    fieldErrors: {},
    stepError: '',
    saving: false,

    init() {
        window.addEventListener('pageshow', () => {
            this.saving = false;
            if (this.editing) {
                this.$nextTick(() => this.syncDomFromState());
            }
        });

        if (this.$root instanceof HTMLElement) {
            this.$root.querySelectorAll('[data-ssr-sk]').forEach((opt) => opt.remove());
        }

        if (!this.ssCode && this.objectivesCatalog.length > 0) {
            this.ssCode = this.objectivesCatalog[0].ss_code || 'SS-01';
        }
        const matchingSk = this.skOptions();
        if (!this.skCode && matchingSk.length > 0) {
            this.skCode = matchingSk[0].sk_code;
        }
        this.syncSelectedSk(false);
        this.syncKpiSelectFromValue();
        this.syncAutoSkipResidual();
        this.$nextTick(() => this.syncDomFromState());

        this.$watch('li', () => this.syncAutoSkipResidual());
        this.$watch('ii', () => this.syncAutoSkipResidual());
        this.$watch('currentStep', () => {
            this.$nextTick(() => ScrollTrigger.refresh());
        });
        this.$watch('showAllSteps', () => {
            this.$nextTick(() => ScrollTrigger.refresh());
        });
    },

    syncDomFromState() {
        if (!(this.$root instanceof HTMLElement)) return;
        const bindings = [
            ['#f_raci_r', this.raciR],
            ['#f_raci_a', this.raciA],
            ['#f_raci_c', this.raciC],
            ['#f_raci_i', this.raciI],
            ['#f_ss_code', this.ssCode],
            ['#f_sk_code', this.skCode],
            ['#f_kpi_select', this.kpiSelectVal],
            ['#f_risk_category_id', this.categoryIdVal],
            ['#f_source', this.sourceVal],
            ['#f_related_unit', this.relatedUnitVal],
            ['#f_li', String(this.li)],
            ['#f_ii', String(this.ii)],
            ['#f_control_availability', this.controlAvailability],
            ['#f_control_adequacy', this.controlAdequacy],
            ['#f_lr', String(this.lr)],
            ['#f_ir', String(this.ir)],
            ['#f_option', this.option],
            ['#f_pic', this.picVal],
            ['#f_status', this.status],
            ['#f_monitoring_frequency', this.monitoringFrequency],
            ['#f_lt', String(this.lt)],
            ['#f_it', String(this.it)],
        ];
        bindings.forEach(([sel, val]) => {
            const el = this.$root.querySelector(sel);
            if (el instanceof HTMLSelectElement && val !== undefined && val !== null) {
                const target = String(val);
                if (Array.from(el.options).some((opt) => opt.value === target)) {
                    el.value = target;
                }
            }
        });

        const dateInputs = [
            ['#f_start_date', this.startDateDisplay],
            ['#f_due', this.dueDateDisplay],
            ['#f_approved_at', this.approvedAtDisplay],
            ['#f_evidence_label', this.evidenceLabel],
            ['#f_evidence_url', this.evidenceUrl],
        ];
        dateInputs.forEach(([sel, val]) => {
            const el = this.$root.querySelector(sel);
            if (el instanceof HTMLInputElement && val !== undefined && val !== null) {
                el.value = String(val);
            }
        });

        const actionEls = this.$root.querySelectorAll('input[name^="mitigation_actions["][name$="[description]"]');
        actionEls.forEach((el, idx) => {
            if (el instanceof HTMLInputElement && this.actionItems[idx]) {
                el.value = String(this.actionItems[idx].description ?? '');
            }
        });
    },

    skOptions() {
        return this.objectivesCatalog.filter((o) => !this.ssCode || o.ss_code === this.ssCode);
    },

    hasUnitSkForSelectedSs() {
        if (!this.ssCode) return this.objectivesCatalog.length > 0;
        const map = this.unitTotalSkBySs || {};
        if (Object.prototype.hasOwnProperty.call(map, this.ssCode)) {
            return Number(map[this.ssCode]) > 0;
        }
        return this.skOptions().length > 0;
    },

    emptySkReason() {
        if (this.hasUnitSkForSelectedSs()) {
            return 'Seluruh Sasaran Kinerja unit pada Sasaran Strategis ini sudah dipakai pada periode ini. Hapus atau ubah risiko terkait, atau pilih Sasaran Strategis (SS) lain.';
        }
        return 'Unit ini tidak memiliki Sasaran Kinerja pada Sasaran Strategis tersebut. Silakan pilih Sasaran Strategis (SS) lain yang memiliki daftar SK unit Anda.';
    },

    kpiOptions() {
        const base = Array.isArray(this.ssKpiCatalog?.[this.ssCode]) ? [...this.ssKpiCatalog[this.ssCode]] : [];
        if (this.kpiHint && !base.includes(this.kpiHint)) {
            base.unshift(this.kpiHint);
        }
        return base;
    },

    hasValidKpiChoice() {
        return Boolean(this.kpiSelectVal && this.kpiSelectVal !== '__custom__');
    },

    kpiInputPlaceholder() {
        if (this.kpiSuggestion) {
            return 'Saran: ' + this.kpiSuggestion;
        }
        if (this.kpiHint) {
            return 'Saran bawaan SK: ' + this.kpiHint;
        }
        return 'Ketik indikator kinerja secara spesifik atau pilih saran dari daftar di atas';
    },

    syncKpiSelectFromValue() {
        const cur = String(this.kpiIndicator || '').trim();
        if (!cur) {
            this.kpiSelectVal = '';
            this.kpiSuggestion = '';
            return;
        }
        const opts = this.kpiOptions();
        if (opts.includes(cur)) {
            this.kpiSelectVal = cur;
            this.kpiSuggestion = '';
        } else {
            this.kpiSelectVal = '__custom__';
            this.kpiSuggestion = '';
        }
    },

    onKpiSelectChange() {
        if (this.kpiSelectVal === '__custom__') {
            this.kpiSuggestion = '';
            this.kpiDirty = true;
            this.$nextTick(() => this.$root?.querySelector('#f_kpi_indicator')?.focus());
            return;
        }
        if (this.kpiSelectVal) {
            // Tampilkan sebagai saran/placeholder tanpa menimpa teks yang sudah diketik pengguna
            this.kpiSuggestion = this.kpiSelectVal;
            this.clearError('kpi_indicator');
        } else {
            this.kpiSuggestion = '';
        }
    },

    applyKpiSuggestion() {
        if (this.kpiSuggestion) {
            this.kpiIndicator = this.kpiSuggestion;
            this.kpiDirty = true;
            this.clearError('kpi_indicator');
        }
    },

    onSsChange() {
        const list = this.skOptions();
        this.skCode = list.length > 0 ? list[0].sk_code : '';
        this.syncSelectedSk(false);
        this.kpiSuggestion = '';
        if (!this.kpiDirty) {
            this.syncKpiSelectFromValue();
        }
        this.clearError('ss_code');
        this.$nextTick(() => this.syncDomFromState());
    },

    syncSelectedSk(allowHintPrefill = false) {
        const found = this.objectivesCatalog.find((o) => o.sk_code === this.skCode)
            || (!this.skCode ? null : this.objectivesCatalog.find((o) => String(o.id) === String(this.selectedObjectiveId)));
        if (!found) {
            this.selectedObjectiveId = '';
            this.objectiveCode = this.skCode;
            this.objectiveName = this.editing ? (this.objectiveName || this.ssCatalog[this.ssCode] || '') : (this.ssCatalog[this.ssCode] || '');
            this.kpiHint = '';
            this.workProgramHint = '';
            return;
        }
        this.selectedObjectiveId = String(found.id);
        this.ssCode = found.ss_code || this.ssCode;
        this.skCode = found.sk_code || found.code || this.skCode;
        this.objectiveCode = this.skCode;
        this.objectiveName = found.name || '';
        this.kpiHint = found.kpi_indicator || '';
        this.workProgramHint = Array.isArray(found.work_programs) && found.work_programs.length > 0
            ? String(found.work_programs[0] || '')
            : '';
        this.clearError('sk_code');
        this.clearError('objective');
    },

    applyKpiHint() {
        if (this.kpiHint) {
            this.kpiIndicator = this.kpiHint;
            this.kpiDirty = true;
            this.syncKpiSelectFromValue();
            this.clearError('kpi_indicator');
        }
    },

    applyWorkProgramHint() {
        if (this.workProgramHint) {
            this.workProgram = this.workProgramHint;
            this.clearError('work_program');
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

    parseFlexibleDate(raw) {
        const val = String(raw ?? '').trim();
        if (!val) return '';

        let y = 0;
        let m = 0;
        let d = 0;
        const isoMatch = val.match(/^(\d{4})-(\d{1,2})-(\d{1,2})$/);
        const dmyMatch = val.match(/^(\d{1,2})[\/\-](\d{1,2})[\/\-](\d{4})$/);

        if (isoMatch) {
            y = Number(isoMatch[1]);
            m = Number(isoMatch[2]);
            d = Number(isoMatch[3]);
        } else if (dmyMatch) {
            d = Number(dmyMatch[1]);
            m = Number(dmyMatch[2]);
            y = Number(dmyMatch[3]);
        } else {
            return null;
        }

        if (y < 1900 || y > 2100 || m < 1 || m > 12 || d < 1 || d > 31) {
            return null;
        }
        const probe = new Date(Date.UTC(y, m - 1, d));
        if (probe.getUTCFullYear() !== y || probe.getUTCMonth() !== m - 1 || probe.getUTCDate() !== d) {
            return null;
        }

        return `${String(y).padStart(4, '0')}-${String(m).padStart(2, '0')}-${String(d).padStart(2, '0')}`;
    },

    dateErrorKey(field) {
        return field === 'startDate' ? 'start_date' : (field === 'dueDate' ? 'due' : 'approved_at');
    },

    onDateDisplayInput(field, rawValue) {
        const displayProp = `${field}Display`;
        this[displayProp] = rawValue;
        const parsed = this.parseFlexibleDate(rawValue);
        if (parsed === '') {
            this[field] = '';
            this.clearError(this.dateErrorKey(field));
        } else if (parsed) {
            this[field] = parsed;
            this.clearError(this.dateErrorKey(field));
        } else {
            this[field] = '';
        }
    },

    onDateDisplayBlur(field) {
        const displayProp = `${field}Display`;
        const raw = String(this[displayProp] ?? '').trim();
        if (!raw) {
            this[field] = '';
            this[displayProp] = '';
            return;
        }
        const parsed = this.parseFlexibleDate(raw);
        if (parsed) {
            this[field] = parsed;
            this[displayProp] = this.formatDateId(parsed);
            this.clearError(this.dateErrorKey(field));
        } else {
            this[field] = '';
            this.fieldErrors[this.dateErrorKey(field)] = 'Format tanggal tidak valid. Gunakan dd/mm/yyyy (contoh: 15/03/2026) atau yyyy-mm-dd.';
        }
    },

    onNativeDatePick(field, isoValue) {
        const displayProp = `${field}Display`;
        const parsed = this.parseFlexibleDate(isoValue);
        if (parsed) {
            this[field] = parsed;
            this[displayProp] = this.formatDateId(parsed);
            this.clearError(this.dateErrorKey(field));
        } else if (!isoValue) {
            this[field] = '';
            this[displayProp] = '';
            this.clearError(this.dateErrorKey(field));
        }
    },

    openDatePicker(refName) {
        const picker = this.$refs?.[refName];
        if (!(picker instanceof HTMLInputElement)) return;
        try {
            if (typeof picker.showPicker === 'function') {
                picker.showPicker();
                return;
            }
        } catch (_) {
            // Lanjutkan fallback focus/click jika showPicker tidak diizinkan.
        }
        picker.focus();
        picker.click();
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
            ['action', 'pic', 'start_date', 'due'].forEach((n) => this.clearError(n));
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
        const l = Math.min(5, Math.max(1, Number(likelihood) || 1));
        const i = Math.min(5, Math.max(1, Number(impact) || 1));
        return this.matrixCodes?.[l]?.[i] || this.matrixCodes?.[String(l)]?.[String(i)] || 'H';
    },

    appetiteLevel(likelihood, impact) {
        const l = Math.min(5, Math.max(1, Number(likelihood) || 1));
        const i = Math.min(5, Math.max(1, Number(impact) || 1));
        const val = this.appetiteMatrix?.[l]?.[i] || this.appetiteMatrix?.[String(l)]?.[String(i)];
        if (val) return val;
        const score = l * i;
        if (score <= 4) return 'Rendah';
        if (score <= 9) return 'Moderat';
        if (score <= 15) return 'Tinggi';
        return 'Ekstrem';
    },

    isOutsideAppetite(likelihood, impact) {
        return ['Tinggi', 'Ekstrem'].includes(this.appetiteLevel(likelihood, impact));
    },

    appetiteLabel(likelihood, impact) {
        const lvl = this.appetiteLevel(likelihood, impact);
        return `${lvl} (${this.isOutsideAppetite(likelihood, impact) ? 'Luar Appetite' : 'Dalam Appetite'})`;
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

    resetFeedback() {
        this.fieldErrors = {};
        this.serverErrors = {};
        this.stepError = '';
        this.saving = false;
    },

    resetWizard() {
        const d = this.cleanDefaults || {};
        this.currentStep = 1;
        this.furthestStep = this.editing ? 4 : 1;
        this.showAllSteps = Boolean(this.readOnlyPlanning);
        this.resetFeedback();

        this.ssCode = d.ssCode || 'SS-01';
        this.skCode = d.skCode || '';
        this.selectedObjectiveId = String(d.riskObjectiveId ?? '');
        this.objectiveName = d.objective ?? '';
        this.objectiveCode = d.objectiveCode ?? '';
        this.kpiIndicator = d.kpiIndicator ?? '';
        this.kpiSelectVal = '';
        this.kpiSuggestion = '';
        this.kpiDirty = Boolean(d.kpiIndicator);
        this.workProgram = d.workProgram ?? '';
        this.workProgramHint = '';
        this.eventText = d.event ?? '';
        this.causeText = d.cause ?? '';
        this.impactText = d.impactDesc ?? '';
        this.sourceVal = d.source || 'Internal';
        this.ownerVal = d.owner ?? '';
        this.relatedUnitVal = d.relatedUnit || 'Internal Unit Sendiri';
        this.raciR = d.raciR ?? '';
        this.raciA = d.raciA ?? '';
        this.raciC = d.raciC ?? '';
        this.raciI = d.raciI ?? '';
        this.categoryIdVal = String(d.riskCategoryId ?? '');
        this.li = Number(d.li ?? 3);
        this.ii = Number(d.ii ?? 3);
        this.controlAvailability = d.controlAvailability || 'Ada (Formal)';
        this.controlAdequacy = d.controlAdequacy || 'Memadai';
        this.controlExecution = Number(d.controlExecution ?? 100);
        this.controlText = d.control ?? '';
        this.lr = Number(d.lr ?? 3);
        this.ir = Number(d.ir ?? 3);
        this.option = d.option || 'Reducing';
        this.actionSummary = d.action ?? '';
        this.picVal = d.pic || '';
        this.startDate = d.startDate || '';
        this.startDateDisplay = d.startDateDisplay ?? (this.startDate ? this.formatDateId(this.startDate) : '');
        this.dueDate = d.dueDate || '';
        this.dueDateDisplay = d.dueDateDisplay ?? (this.dueDate ? this.formatDateId(this.dueDate) : '');
        this.monitoringMedia = d.monitoringMedia || 'Rapat Evaluasi Triwulan & Laporan Unit';
        this.monitoringFrequency = d.monitoringFrequency || 'Triwulan';
        this.status = d.status || 'Belum Dilaksanakan';
        this.evidenceLabel = d.evidenceLabel ?? '';
        this.evidenceUrl = d.evidenceUrl ?? '';
        this.lt = Number(d.lt ?? 2);
        this.it = Number(d.it ?? 2);
        this.approvedByName = d.approvedByName ?? '';
        this.approvedAt = d.approvedAt ?? '';
        this.approvedAtDisplay = d.approvedAtDisplay ?? (this.approvedAt ? this.formatDateId(this.approvedAt) : '');
        this.actionItems = [{ id: null, description: '' }];

        if (this.$root instanceof HTMLElement) {
            const fileEl = this.$root.querySelector('[name="evidence_file"]');
            if (fileEl instanceof HTMLInputElement) {
                fileEl.value = '';
            }
        }

        this.syncSelectedSk(false);
        this.syncKpiSelectFromValue();
        this.syncAutoSkipResidual();
        this.$nextTick(() => this.syncDomFromState());
    },

    checkEvidenceFile(fileInput) {
        const msg = validateEvidenceInputElement(fileInput);
        if (msg) {
            this.fieldErrors.evidence_file = msg;
            if (fileInput instanceof HTMLInputElement) {
                fileInput.value = '';
            }
            return false;
        }
        if (fileInput instanceof HTMLInputElement && fileInput.files && fileInput.files.length > 0) {
            this.clearError('evidence_file');
        }
        return !this.fieldErrors.evidence_file;
    },

    validateEvidenceInput(event) {
        const input = event?.target;
        if (input instanceof HTMLInputElement && (!input.files || input.files.length === 0)) {
            this.clearError('evidence_file');
            this.stepError = '';
            return;
        }
        const ok = this.checkEvidenceFile(input);
        this.stepError = ok ? '' : (this.fieldErrors.evidence_file || '');
    },

    checkEvidenceUrl() {
        const msg = validateEvidenceUrlValue(this.evidenceUrl);
        if (msg) {
            this.fieldErrors.evidence_url = msg;
            return false;
        }
        this.clearError('evidence_url');
        return true;
    },

    scrollToWizardTop() {
        const active = document.activeElement;
        if (active instanceof HTMLElement && this.$root instanceof HTMLElement && this.$root.contains(active)) {
            active.blur();
        }
        this.$nextTick(() => {
            window.requestAnimationFrame(() => {
                const prefersReduced = Boolean(window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches);
                const target = this.$root instanceof HTMLElement ? this.$root : document.getElementById('form-risiko');
                if (target) {
                    const topOffset = Math.max(0, Math.round(window.scrollY + target.getBoundingClientRect().top - 76));
                    window.scrollTo({ top: topOffset, behavior: prefersReduced ? 'auto' : 'smooth' });
                } else {
                    window.scrollTo({ top: 0, behavior: prefersReduced ? 'auto' : 'smooth' });
                }
            });
        });
    },

    canGoTo(step) {
        return this.showAllSteps || step <= this.furthestStep;
    },

    goTo(step) {
        if (this.canGoTo(step)) {
            const changed = this.currentStep !== step;
            this.currentStep = step;
            this.stepError = '';
            if (changed) {
                this.scrollToWizardTop();
            }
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
            const startRaw = String(this.startDateDisplay ?? '').trim();
            if (startRaw) {
                const parsedStart = this.parseFlexibleDate(startRaw);
                if (!parsedStart) {
                    this.fieldErrors.start_date = 'Format tanggal tidak valid. Gunakan dd/mm/yyyy (contoh: 15/03/2026) atau yyyy-mm-dd.';
                    stepElement.querySelector('[name="start_date"]')?.focus();
                    return false;
                }
                this.startDate = parsedStart;
            } else {
                this.startDate = '';
            }

            const dueRaw = String(this.dueDateDisplay ?? '').trim();
            if (dueRaw) {
                const parsedDue = this.parseFlexibleDate(dueRaw);
                if (!parsedDue) {
                    this.fieldErrors.due = 'Format tanggal tidak valid. Gunakan dd/mm/yyyy (contoh: 15/12/2026) atau yyyy-mm-dd.';
                    stepElement.querySelector('[name="due"]')?.focus();
                    return false;
                }
                this.dueDate = parsedDue;
            } else {
                this.dueDate = '';
            }

            if (this.startDate && this.dueDate && this.dueDate < this.startDate) {
                this.fieldErrors.due = 'Target waktu selesai harus sama atau setelah tanggal mulai.';
                stepElement.querySelector('[name="due"]')?.focus();
                return false;
            }
            const evInput = stepElement.querySelector('[name="evidence_file"]');
            if (evInput && !this.checkEvidenceFile(evInput)) {
                this.stepError = this.fieldErrors.evidence_file || '';
                evInput.focus();
                return false;
            }
            if (!this.checkEvidenceUrl()) {
                this.stepError = this.fieldErrors.evidence_url || '';
                stepElement.querySelector('[name="evidence_url"]')?.focus();
                return false;
            }
        }

        if (step === 4) {
            const approvedRaw = String(this.approvedAtDisplay ?? '').trim();
            if (approvedRaw) {
                const parsedApproved = this.parseFlexibleDate(approvedRaw);
                if (!parsedApproved) {
                    this.fieldErrors.approved_at = 'Format tanggal pengesahan tidak valid. Gunakan dd/mm/yyyy (contoh: 08/12/2026) atau yyyy-mm-dd.';
                    stepElement.querySelector('[name="approved_at"]')?.focus();
                    return false;
                }
                this.approvedAt = parsedApproved;
            } else {
                this.approvedAt = '';
            }

            if (this.lt > this.effectiveLr() || this.it > this.effectiveIr()) {
                if (this.lt > this.effectiveLr()) {
                    this.fieldErrors.lt = 'Target likelihood tidak boleh lebih besar dari likelihood residual.';
                }
                if (this.it > this.effectiveIr()) {
                    this.fieldErrors.it = 'Target impact tidak boleh lebih besar dari impact residual.';
                }
                stepElement.querySelector(this.lt > this.effectiveLr() ? '[name="lt"]' : '[name="it"]')?.focus();
                return false;
            }
        }

        Array.from(stepElement.querySelectorAll('[name]')).forEach(({ name }) => this.clearError(name));
        if (advance) {
            this.syncAutoSkipResidual();
            this.furthestStep = Math.max(this.furthestStep, Math.min(step + 1, 4));
            this.currentStep = Math.min(step + 1, 4);
            this.scrollToWizardTop();
        }

        return true;
    },

    back() {
        this.stepError = '';
        const prev = Math.max(this.currentStep - 1, 1);
        const changed = prev !== this.currentStep;
        this.currentStep = prev;
        if (changed) {
            this.scrollToWizardTop();
        }
    },

    submitRisk() {
        if (this.readOnlyPlanning) {
            return;
        }
        this.syncAutoSkipResidual();

        const evInput = this.$root.querySelector('[name="evidence_file"]');
        if (evInput && !this.checkEvidenceFile(evInput)) {
            this.currentStep = 3;
            this.stepError = this.fieldErrors.evidence_file || '';
            this.scrollToWizardTop();
            this.$nextTick(() => evInput.focus());
            return;
        }
        if (!this.checkEvidenceUrl()) {
            this.currentStep = 3;
            this.stepError = this.fieldErrors.evidence_url || '';
            this.scrollToWizardTop();
            this.$nextTick(() => this.$root.querySelector('[name="evidence_url"]')?.focus());
            return;
        }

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
    };
});

Alpine.data('riskToast', () => ({
    visible: true,
    init() {
        window.setTimeout(() => {
            this.visible = false;
        }, 5500);
    },
}));

Alpine.start();

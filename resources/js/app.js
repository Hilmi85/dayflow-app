import Alpine from 'alpinejs';

// Ensure CSS :active tap feedback responds reliably on iOS Safari.
document.addEventListener('touchstart', () => {}, { passive: true });

const THEME_KEY = 'dayflow-theme';
const THEMES = ['light', 'dark', 'system'];
const colorSchemeQuery = window.matchMedia('(prefers-color-scheme: dark)');

const readPreference = () => {
    try {
        const stored = window.localStorage.getItem(THEME_KEY);

        return THEMES.includes(stored) ? stored : 'system';
    } catch {
        return 'system';
    }
};

const resolvesToDark = (preference) => preference === 'dark' || (preference === 'system' && colorSchemeQuery.matches);

const applyTheme = (preference = readPreference()) => {
    const dark = resolvesToDark(preference);
    const root = document.documentElement;

    root.classList.toggle('dark', dark);
    root.style.colorScheme = dark ? 'dark' : 'light';
    window.dispatchEvent(new CustomEvent('dayflow:theme-changed', { detail: { preference, dark } }));

    return dark;
};

const setTheme = (preference) => {
    const next = THEMES.includes(preference) ? preference : 'system';

    try {
        window.localStorage.setItem(THEME_KEY, next);
    } catch {
        // Storage may be unavailable (private mode); the theme still applies for this page view.
    }

    return applyTheme(next);
};

window.DayflowTheme = {
    getPreference: readPreference,
    resolve: resolvesToDark,
    apply: applyTheme,
    set: setTheme,
};

colorSchemeQuery.addEventListener('change', () => {
    if (readPreference() === 'system') {
        applyTheme('system');
    }
});

// Refresh pages restored from the browser back-forward cache so auth guards run again.
window.addEventListener('pageshow', (event) => {
    if (event.persisted) {
        window.location.reload();

        return;
    }

    applyTheme();
});

Alpine.data('themeToggle', () => ({
    dark: document.documentElement.classList.contains('dark'),

    init() {
        this.dark = document.documentElement.classList.contains('dark');
        window.addEventListener('dayflow:theme-changed', (event) => {
            this.dark = event.detail.dark;
        });
    },

    toggle() {
        this.dark = window.DayflowTheme.set(this.dark ? 'light' : 'dark');
    },
}));

Alpine.data('themePicker', () => ({
    preference: window.DayflowTheme.getPreference(),

    init() {
        window.addEventListener('dayflow:theme-changed', (event) => {
            this.preference = event.detail.preference;
        });
    },

    choose(value) {
        window.DayflowTheme.set(value);
    },
}));

Alpine.data('submitForm', (confirmMessage = null) => ({
    submitting: false,

    submit(event) {
        if (this.submitting) {
            event.preventDefault();

            return;
        }

        if (confirmMessage && !window.confirm(confirmMessage)) {
            event.preventDefault();

            return;
        }

        this.submitting = true;
    },
}));

Alpine.data('onboardingTour', () => ({
    index: 0,
    steps: [],
    ready: false,
    submitting: false,
    placement: 'bottom',
    hasTarget: false,
    spotlightStyle: '',
    tooltipStyle: '',
    arrowStyle: '',
    sidebarRequested: false,
    timerId: null,

    init() {
        this.steps = Array.from(this.$el.querySelectorAll('[data-tour-step]')).map((el) => ({
            selector: `[data-tour="${el.dataset.tourStep}"]`,
            placement: el.dataset.placement || 'bottom',
        }));

        document.body.classList.add('overflow-hidden');

        this.boundResize = () => this.prepareTarget();
        this.boundScroll = () => this.updatePosition();

        window.addEventListener('resize', this.boundResize);
        window.addEventListener('scroll', this.boundScroll, true);

        this.prepareTarget();
    },

    destroy() {
        clearTimeout(this.timerId);
        document.body.classList.remove('overflow-hidden');
        window.removeEventListener('resize', this.boundResize);
        window.removeEventListener('scroll', this.boundScroll, true);

        if (this.sidebarRequested) {
            window.dispatchEvent(new CustomEvent('dayflow:sidebar-close'));
        }
    },

    targetElement() {
        const selector = this.steps[this.index]?.selector;

        return selector ? document.querySelector(selector) : null;
    },

    prepareTarget() {
        const target = this.targetElement();
        const mobile = window.innerWidth < 1024;
        const inSidebar = Boolean(target?.closest('#sidebar'));

        clearTimeout(this.timerId);

        if (mobile) {
            if (inSidebar) {
                if (!this.sidebarRequested) {
                    this.sidebarRequested = true;
                    window.dispatchEvent(new CustomEvent('dayflow:sidebar-open'));
                    this.timerId = setTimeout(() => {
                        this.updatePosition();
                        this.ready = true;
                    }, 260);

                    return;
                }
            } else if (this.sidebarRequested) {
                this.sidebarRequested = false;
                window.dispatchEvent(new CustomEvent('dayflow:sidebar-close'));
            }
        }

        this.$nextTick(() => {
            this.updatePosition();
            this.ready = true;
        });
    },

    updatePosition() {
        const target = this.targetElement();
        const tooltip = this.$refs.tooltip;

        if (!target || !tooltip) {
            this.hasTarget = false;
            this.spotlightStyle = 'display:none';
            this.tooltipStyle = 'left:50%;top:50%;transform:translate(-50%,-50%);';

            return;
        }

        const vw = window.innerWidth;
        const vh = window.innerHeight;
        const margin = 16;
        const gap = 14;
        const pad = 6;
        const rect = target.getBoundingClientRect();
        const tooltipWidth = tooltip.offsetWidth || 320;
        const tooltipHeight = tooltip.offsetHeight || 180;
        const inMobileSidebar = vw < 1024 && Boolean(target.closest('#sidebar'));

        this.hasTarget = true;
        this.spotlightStyle = `left:${Math.round(rect.left - pad)}px;top:${Math.round(rect.top - pad)}px;width:${Math.round(rect.width + pad * 2)}px;height:${Math.round(rect.height + pad * 2)}px;`;
        this.arrowStyle = '';

        let placement = this.steps[this.index]?.placement || 'bottom';

        if (placement === 'right' && (inMobileSidebar || rect.right + gap + tooltipWidth > vw - margin)) {
            placement = 'bottom';
        }

        if (placement === 'left' && rect.left - gap - tooltipWidth < margin) {
            placement = 'bottom';
        }

        if (placement === 'bottom' && rect.bottom + gap + tooltipHeight > vh - margin && rect.top - gap - tooltipHeight >= margin) {
            placement = 'top';
        }

        if (placement === 'top' && rect.top - gap - tooltipHeight < margin && rect.bottom + gap + tooltipHeight <= vh - margin) {
            placement = 'bottom';
        }

        let left;
        let top;

        if (placement === 'right') {
            left = rect.right + gap;
            top = rect.top + rect.height / 2 - tooltipHeight / 2;
        } else if (placement === 'left') {
            left = rect.left - gap - tooltipWidth;
            top = rect.top + rect.height / 2 - tooltipHeight / 2;
        } else if (placement === 'top') {
            left = rect.left + rect.width / 2 - tooltipWidth / 2;
            top = rect.top - gap - tooltipHeight;
        } else {
            left = rect.left + rect.width / 2 - tooltipWidth / 2;
            top = rect.bottom + gap;
        }

        left = Math.min(Math.max(left, margin), Math.max(margin, vw - tooltipWidth - margin));
        top = Math.min(Math.max(top, margin), Math.max(margin, vh - tooltipHeight - margin));

        this.placement = placement;
        this.tooltipStyle = `left:${Math.round(left)}px;top:${Math.round(top)}px;`;

        if (placement === 'top' || placement === 'bottom') {
            const arrowX = Math.min(Math.max(rect.left + rect.width / 2 - left, 22), Math.max(22, tooltipWidth - 22));
            this.arrowStyle = `left:${Math.round(arrowX)}px;`;
        } else {
            const arrowY = Math.min(Math.max(rect.top + rect.height / 2 - top, 22), Math.max(22, tooltipHeight - 22));
            this.arrowStyle = `top:${Math.round(arrowY)}px;`;
        }
    },

    goTo(nextIndex) {
        this.index = Math.max(0, Math.min(this.steps.length - 1, nextIndex));
        this.arrowStyle = '';
        this.prepareTarget();

        this.$nextTick(() => {
            this.$refs.tooltip?.focus({ preventScroll: true });
        });
    },

    previous() {
        if (this.index > 0) {
            this.goTo(this.index - 1);
        }
    },

    next() {
        if (this.index < this.steps.length - 1) {
            this.goTo(this.index + 1);
        }
    },

    focusables() {
        if (!this.$refs.tooltip) {
            return [];
        }

        return [...this.$refs.tooltip.querySelectorAll('button, [href], input, select, textarea, [tabindex]:not([tabindex="-1"])')]
            .filter((el) => !el.hasAttribute('disabled') && el.offsetParent !== null);
    },

    focusFirst() {
        this.focusables()[0]?.focus();
    },

    focusLast() {
        this.focusables().slice(-1)[0]?.focus();
    },

    focusNext() {
        const focusables = this.focusables();

        if (focusables.length === 0) {
            return;
        }

        const current = focusables.indexOf(document.activeElement);
        (focusables[current + 1] || focusables[0]).focus();
    },

    focusPrevious() {
        const focusables = this.focusables();

        if (focusables.length === 0) {
            return;
        }

        const current = focusables.indexOf(document.activeElement);
        (focusables[current - 1] || focusables[focusables.length - 1]).focus();
    },
}));

const readCsrfToken = () => document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') ?? '';

const requestJson = async (url, { method = 'GET', body = null, keepalive = false } = {}) => {
    const response = await fetch(url, {
        method,
        credentials: 'same-origin',
        keepalive,
        headers: {
            Accept: 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
            'X-CSRF-TOKEN': readCsrfToken(),
            ...(body ? { 'Content-Type': 'application/json' } : {}),
        },
        body: body ? JSON.stringify(body) : null,
    });
    const data = await response.json().catch(() => ({}));

    if (!response.ok) {
        throw new Error(data.message || 'Something went wrong. Please try again.');
    }

    return data;
};

const urlBase64ToUint8Array = (base64String) => {
    const padding = '='.repeat((4 - (base64String.length % 4)) % 4);
    const base64 = (base64String + padding).replace(/-/g, '+').replace(/_/g, '/');
    const raw = window.atob(base64);
    const output = new Uint8Array(raw.length);

    for (let index = 0; index < raw.length; index += 1) {
        output[index] = raw.charCodeAt(index);
    }

    return output;
};

Alpine.data('notificationCenter', (config = {}) => ({
    open: false,
    loading: true,
    fetched: false,
    fetching: false,
    actionKey: null,
    reminders: [],
    unreadCount: 0,
    error: '',
    timerId: null,

    init() {
        this.handleVisibility = () => {
            if (document.visibilityState === 'visible') {
                this.refresh({ silent: true });
            }
        };
        this.handleWorkerMessage = (event) => {
            if (event.type === 'dayflow:reminders-changed' || event.data?.type === 'dayflow:reminders-changed') {
                this.refresh({ silent: true });
            }
        };

        document.addEventListener('visibilitychange', this.handleVisibility);
        window.addEventListener('dayflow:reminders-changed', this.handleWorkerMessage);
        if ('serviceWorker' in navigator) {
            navigator.serviceWorker.addEventListener('message', this.handleWorkerMessage);
        }

        this.refresh({ silent: true });
        this.timerId = window.setInterval(() => {
            if (document.visibilityState === 'visible') {
                this.refresh({ silent: true });
            }
        }, 60000);
    },

    destroy() {
        window.clearInterval(this.timerId);
        document.removeEventListener('visibilitychange', this.handleVisibility);
        window.removeEventListener('dayflow:reminders-changed', this.handleWorkerMessage);
        if ('serviceWorker' in navigator) {
            navigator.serviceWorker.removeEventListener('message', this.handleWorkerMessage);
        }
    },

    get groups() {
        const labels = config.groupLabels || {
            overdue: 'Overdue',
            today: 'Today',
            upcoming: 'Upcoming',
            budget: 'Budget watch',
        };

        return Object.entries(labels)
            .map(([key, label]) => ({
                key,
                label,
                items: this.reminders.filter((reminder) => reminder.group === key),
            }))
            .filter((group) => group.items.length > 0);
    },

    toggle() {
        if (this.open) {
            this.open = false;

            return;
        }

        this.open = true;
        this.refresh({ silent: true });
        this.$nextTick(() => this.$refs.panel?.focus({ preventScroll: true }));
    },

    close() {
        if (!this.open) {
            return;
        }

        this.open = false;
        this.$nextTick(() => this.$refs.trigger?.focus({ preventScroll: true }));
    },

    applySummary(data) {
        this.reminders = Array.isArray(data.reminders) ? data.reminders : [];
        this.unreadCount = Number(data.unread_count ?? 0);
    },

    async refresh({ silent = false } = {}) {
        if (this.fetching) {
            return;
        }

        this.fetching = true;

        if (!silent || !this.fetched) {
            this.loading = true;
        }

        try {
            const data = await requestJson(config.remindersUrl);
            this.applySummary(data);
            this.fetched = true;
            this.error = '';
            this.alertDueReminders();
        } catch (error) {
            if (!silent || !this.fetched) {
                this.error = error.message || config.messages?.loadFailed || 'Reminders could not be loaded.';
            }
        } finally {
            this.fetching = false;
            this.loading = false;
        }
    },

    async markRead(reminder) {
        if (reminder.read || this.actionKey) {
            return;
        }

        this.actionKey = reminder.key;

        try {
            const data = await requestJson(config.readUrl, { method: 'POST', body: { key: reminder.key }, keepalive: true });
            this.applySummary(data);
            this.error = '';
        } catch (error) {
            this.error = error.message;
        } finally {
            this.actionKey = null;
        }
    },

    async markAllRead() {
        if (this.unreadCount === 0 || this.actionKey) {
            return;
        }

        this.actionKey = '*';

        try {
            const data = await requestJson(config.readAllUrl, { method: 'POST' });
            this.applySummary(data);
            this.error = '';
        } catch (error) {
            this.error = error.message;
        } finally {
            this.actionKey = null;
        }
    },

    async dismiss(reminder) {
        if (this.actionKey) {
            return;
        }

        this.actionKey = reminder.key;

        try {
            const data = await requestJson(config.dismissUrl, { method: 'POST', body: { key: reminder.key } });
            this.applySummary(data);
            this.error = '';
        } catch (error) {
            this.error = error.message;
        } finally {
            this.actionKey = null;
        }
    },

    toneClass(tone) {
        return {
            danger: 'bg-danger-soft text-danger-soft-ink',
            warning: 'bg-warning-soft text-warning-soft-ink',
            accent: 'bg-accent-soft text-accent-soft-ink',
            success: 'bg-success-soft text-success-soft-ink',
        }[tone] || 'bg-surface-subtle text-ink-muted';
    },

    // While the app is open, surface today's/overdue reminders as a system notification too.
    alertDueReminders() {
        if (!('Notification' in window) || window.Notification.permission !== 'granted') {
            return;
        }

        this.reminders
            .filter((reminder) => !reminder.read && (reminder.group === 'overdue' || reminder.group === 'today'))
            .forEach((reminder) => {
                const storageKey = `dayflow:alerted:${reminder.key}`;

                try {
                    if (window.localStorage.getItem(storageKey)) {
                        return;
                    }

                    window.localStorage.setItem(storageKey, '1');
                } catch {
                    return;
                }

                this.showLocalNotification(reminder);
            });
    },

    showLocalNotification(reminder) {
        const options = {
            body: reminder.message,
            icon: '/icons/icon-192.png',
            badge: '/icons/badge-72.png',
            tag: reminder.key,
            data: { url: reminder.url },
        };

        if ('serviceWorker' in navigator) {
            navigator.serviceWorker.getRegistration()
                .then((registration) => {
                    if (registration) {
                        return registration.showNotification(reminder.title, options);
                    }

                    this.fallbackLocalNotification(reminder);

                    return undefined;
                })
                .catch(() => this.fallbackLocalNotification(reminder));

            return;
        }

        this.fallbackLocalNotification(reminder);
    },

    fallbackLocalNotification(reminder) {
        try {
            const notification = new window.Notification(reminder.title, {
                body: reminder.message,
                icon: '/icons/icon-192.png',
                tag: reminder.key,
            });

            notification.onclick = () => {
                window.focus();
                window.location.href = reminder.url;
                notification.close();
            };
        } catch {
            // Notification construction can still be blocked by the browser; the bell remains available.
        }
    },
}));

Alpine.data('pwaInstallPrompt', () => ({
    installPrompt: null,
    installing: false,
    iosHelpOpen: false,
    isStandalone: false,
    showIOSHint: false,

    init() {
        this.isStandalone = window.matchMedia('(display-mode: standalone)').matches || window.navigator.standalone === true;
        const isIOS = /iphone|ipad|ipod/i.test(window.navigator.userAgent)
            || (window.navigator.platform === 'MacIntel' && window.navigator.maxTouchPoints > 1);
        this.showIOSHint = isIOS && !this.isStandalone;

        this.handleInstallPrompt = (event) => {
            event.preventDefault();
            this.installPrompt = event;
        };
        this.handleInstalled = () => {
            this.installPrompt = null;
            this.iosHelpOpen = false;
        };

        window.addEventListener('beforeinstallprompt', this.handleInstallPrompt);
        window.addEventListener('appinstalled', this.handleInstalled);
    },

    destroy() {
        window.removeEventListener('beforeinstallprompt', this.handleInstallPrompt);
        window.removeEventListener('appinstalled', this.handleInstalled);
    },

    async install() {
        if (!this.installPrompt || this.installing) {
            return;
        }

        this.installing = true;
        const promptEvent = Alpine.raw(this.installPrompt);

        try {
            promptEvent.prompt();
            await promptEvent.userChoice;
        } catch {
            // The browser may dismiss or reject the install prompt.
        } finally {
            this.installPrompt = null;
            this.installing = false;
        }
    },
}));

Alpine.data('notificationSettings', (config = {}) => ({
    messages: config.messages || {},
    pushConfigured: Boolean(config.pushConfigured),
    vapidPublicKey: config.vapidPublicKey || '',
    subscribeUrl: config.subscribeUrl || '',
    subscriptionsUrl: config.subscriptionsUrl || '',
    testUrl: config.testUrl || '',
    devices: Array.isArray(config.devices) ? config.devices : [],
    supported: false,
    permission: 'default',
    subscribed: false,
    busy: false,
    testing: false,
    message: '',
    error: '',
    isStandalone: false,
    showIOSHint: false,
    registration: null,
    subscription: null,

    async init() {
        this.permission = 'Notification' in window ? window.Notification.permission : 'default';
        this.isStandalone = window.matchMedia('(display-mode: standalone)').matches || window.navigator.standalone === true;
        const isIOS = /iphone|ipad|ipod/i.test(window.navigator.userAgent)
            || (window.navigator.platform === 'MacIntel' && window.navigator.maxTouchPoints > 1);
        this.showIOSHint = isIOS && !this.isStandalone;

        this.handleWorkerMessage = async (event) => {
            if (event.data?.type !== 'dayflow:push-subscription-changed') {
                return;
            }

            this.subscription = null;
            this.error = '';
            try {
                await this.syncExistingSubscription();
            } catch (error) {
                this.error = error?.message || this.messages.refreshFailed || 'Could not refresh this device subscription.';
            }
        };

        if ('serviceWorker' in navigator) {
            navigator.serviceWorker.addEventListener('message', this.handleWorkerMessage);
        }

        this.supported = Boolean(
            this.pushConfigured
            && 'serviceWorker' in navigator
            && 'PushManager' in window
            && 'Notification' in window
        );

        if (!this.supported) {
            return;
        }

        try {
            this.registration = await navigator.serviceWorker.register('/sw.js', { scope: '/', updateViaCache: 'none' });
            this.subscription = await this.registration.pushManager.getSubscription();

            if (this.subscription) {
                this.subscribed = true;

                try {
                    await this.syncDevice(this.subscription);
                } catch (error) {
                    this.error = error?.message || this.messages.refreshFailed || 'Could not refresh this device subscription.';
                }
            }
        } catch {
            this.supported = false;
        }
    },

    destroy() {
        if ('serviceWorker' in navigator) {
            navigator.serviceWorker.removeEventListener('message', this.handleWorkerMessage);
        }
    },

    async syncExistingSubscription() {
        if (!this.registration) {
            return;
        }

        let subscription = this.subscription ?? await this.registration.pushManager.getSubscription();

        if (!subscription && this.permission === 'granted') {
            try {
                subscription = await this.registration.pushManager.subscribe({
                    userVisibleOnly: true,
                    applicationServerKey: urlBase64ToUint8Array(this.vapidPublicKey),
                });
            } catch {
                subscription = null;
            }
        }

        if (!subscription) {
            this.subscription = null;
            this.subscribed = false;

            return;
        }

        this.subscription = subscription;
        await this.syncDevice(subscription);
        this.subscribed = true;
    },

    async syncDevice(subscription) {
        const json = typeof subscription.toJSON === 'function' ? subscription.toJSON() : {};
        const keys = json.keys || {};
        const data = await requestJson(this.subscribeUrl, {
            method: 'POST',
            body: {
                endpoint: subscription.endpoint,
                keys: {
                    p256dh: keys.p256dh,
                    auth: keys.auth,
                },
                content_encoding: 'aes128gcm',
            },
        });

        if (data.device) {
            this.upsertDevice(data.device);
        }

        return data;
    },

    upsertDevice(device) {
        const index = this.devices.findIndex((existing) => existing.id === device.id);

        if (index >= 0) {
            this.devices.splice(index, 1, device);
        } else {
            this.devices.push(device);
        }
    },

    async enable() {
        if (this.busy) {
            return;
        }

        this.busy = true;
        this.message = '';
        this.error = '';

        try {
            if (!this.registration) {
                this.registration = await navigator.serviceWorker.register('/sw.js', { scope: '/', updateViaCache: 'none' });
            }

            const permission = await window.Notification.requestPermission();
            this.permission = permission;

            if (permission !== 'granted') {
                this.error = permission === 'denied'
                    ? this.messages.permissionDenied || 'Notifications are blocked for Dayflow. Allow them in your browser or phone settings and try again.'
                    : this.messages.permissionNotGranted || 'Notification permission was not granted.';

                return;
            }

            await navigator.serviceWorker.ready;

            let subscription = await this.registration.pushManager.getSubscription();

            if (!subscription) {
                subscription = await this.registration.pushManager.subscribe({
                    userVisibleOnly: true,
                    applicationServerKey: urlBase64ToUint8Array(this.vapidPublicKey),
                });
            }

            this.subscription = subscription;
            await this.syncDevice(subscription);
            this.subscribed = true;
            this.message = this.messages.enabled || 'Notifications are on for this device.';
        } catch (error) {
            this.error = error?.message || this.messages.enableFailed || 'Could not enable notifications on this device. Please try again.';
        } finally {
            this.busy = false;
        }
    },

    async disable() {
        if (this.busy) {
            return;
        }

        this.busy = true;
        this.message = '';
        this.error = '';

        try {
            const subscription = this.subscription
                ?? (this.registration ? await this.registration.pushManager.getSubscription() : null);

            if (subscription) {
                const device = this.devices.find((candidate) => candidate.endpoint === subscription.endpoint);

                if (device) {
                    await this.deleteDeviceOnServer(device.id);
                }

                await subscription.unsubscribe();
                this.devices = this.devices.filter((candidate) => candidate.endpoint !== subscription.endpoint);
            }

            this.subscription = null;
            this.subscribed = false;
            this.message = this.messages.disabled || 'Notifications are off for this device.';
        } catch (error) {
            this.error = error?.message || this.messages.disableFailed || 'Could not turn off notifications on this device.';
        } finally {
            this.busy = false;
        }
    },

    async deleteDeviceOnServer(id) {
        await requestJson(`${this.subscriptionsUrl}/${id}`, { method: 'DELETE' });
    },

    async removeDevice(device) {
        if (this.busy) {
            return;
        }

        this.busy = true;
        this.message = '';
        this.error = '';

        try {
            await this.deleteDeviceOnServer(device.id);

            if (this.subscription?.endpoint === device.endpoint) {
                try {
                    await this.subscription.unsubscribe();
                } catch {
                    // The subscription may already be gone; the server record is removed either way.
                }

                this.subscription = null;
                this.subscribed = false;
            }

            this.devices = this.devices.filter((candidate) => candidate.id !== device.id);
            this.message = this.messages.removed || 'Device removed from reminders.';
        } catch (error) {
            this.error = error?.message || this.messages.removeFailed || 'Could not remove this device.';
        } finally {
            this.busy = false;
        }
    },

    async sendTest() {
        if (this.testing) {
            return;
        }

        this.testing = true;
        this.message = '';
        this.error = '';

        try {
            const data = await requestJson(this.testUrl, { method: 'POST' });
            this.message = data.message || this.messages.testSent || 'Test notification sent.';
        } catch (error) {
            this.error = error?.message || this.messages.testFailed || 'Could not send a test notification.';
        } finally {
            this.testing = false;
        }
    },

    formatDate(value) {
        if (!value) {
            return '';
        }

        const date = new Date(value);

        return Number.isNaN(date.getTime())
            ? ''
            : date.toLocaleDateString(undefined, { day: 'numeric', month: 'short', year: 'numeric' });
    },
}));

window.Alpine = Alpine;
Alpine.start();

const chartRegistry = new Map();
let chartModulePromise;
const readToken = (name) => getComputedStyle(document.documentElement).getPropertyValue(name).trim();

const createFinanceChart = (Chart, canvas) => {
    const labels = JSON.parse(canvas.dataset.labels ?? '[]');
    const income = JSON.parse(canvas.dataset.income ?? '[]').map(Number);
    const expense = JSON.parse(canvas.dataset.expense ?? '[]').map(Number);
    const maxValue = Math.max(0, ...income, ...expense);
    const currency = new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 });
    const compact = new Intl.NumberFormat('id-ID', { notation: 'compact', maximumFractionDigits: 1 });

    const tokens = () => ({
        income: readToken('--df-chart-income'),
        expense: readToken('--df-chart-expense'),
        grid: readToken('--df-chart-grid'),
        text: readToken('--df-chart-text'),
        tooltipBg: readToken('--df-chart-tooltip-bg'),
        tooltipText: readToken('--df-chart-tooltip-text'),
    });

    let colors = tokens();

    const applyColors = (chart) => {
        colors = tokens();
        chart.data.datasets[0].backgroundColor = colors.income;
        chart.data.datasets[1].backgroundColor = colors.expense;
        chart.options.plugins.legend.labels.color = colors.text;
        chart.options.plugins.tooltip.backgroundColor = colors.tooltipBg;
        chart.options.plugins.tooltip.titleColor = colors.tooltipText;
        chart.options.plugins.tooltip.bodyColor = colors.tooltipText;
        chart.options.scales.x.ticks.color = colors.text;
        chart.options.scales.y.ticks.color = colors.text;
        chart.options.scales.y.grid.color = colors.grid;
        chart.update('none');
    };

    const chart = new Chart(canvas, {
        type: 'bar',
        data: {
            labels,
            datasets: [
                {
                    label: 'Income',
                    data: income,
                    backgroundColor: colors.income,
                    hoverBackgroundColor: colors.income,
                    borderRadius: 6,
                    maxBarThickness: 22,
                },
                {
                    label: 'Expense',
                    data: expense,
                    backgroundColor: colors.expense,
                    hoverBackgroundColor: colors.expense,
                    borderRadius: 6,
                    maxBarThickness: 22,
                },
            ],
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            animation: window.matchMedia('(prefers-reduced-motion: reduce)').matches
                ? false
                : { duration: 420, easing: 'easeOutQuart' },
            interaction: { mode: 'index', intersect: false },
            plugins: {
                legend: {
                    position: 'bottom',
                    labels: {
                        color: colors.text,
                        usePointStyle: true,
                        pointStyle: 'circle',
                        boxWidth: 8,
                        boxHeight: 8,
                        padding: 16,
                        font: { size: 12 },
                    },
                },
                tooltip: {
                    backgroundColor: colors.tooltipBg,
                    titleColor: colors.tooltipText,
                    bodyColor: colors.tooltipText,
                    padding: 10,
                    cornerRadius: 8,
                    callbacks: {
                        label: (context) => ` ${context.dataset.label}: ${currency.format(context.parsed.y)}`,
                    },
                },
            },
            scales: {
                x: {
                    grid: { display: false },
                    border: { display: false },
                    ticks: { color: colors.text, font: { size: 11 } },
                },
                y: {
                    beginAtZero: true,
                    ...(maxValue === 0 ? { max: 0 } : {}),
                    grid: { color: colors.grid },
                    border: { display: false },
                    ticks: {
                        color: colors.text,
                        font: { size: 11 },
                        callback: (value) => `Rp ${compact.format(value)}`,
                    },
                },
            },
        },
    });

    chartRegistry.set(canvas, { chart, applyColors });

    return chart;
};

const loadChart = async (canvas) => {
    try {
        chartModulePromise ??= import('chart.js').then(({ Chart, BarController, BarElement, CategoryScale, LinearScale, Legend, Tooltip }) => {
            Chart.register(BarController, BarElement, CategoryScale, LinearScale, Legend, Tooltip);

            return Chart;
        });
        const Chart = await chartModulePromise;

        createFinanceChart(Chart, canvas);
    } catch {
        // The text/table equivalent remains available if the chart bundle cannot load.
        canvas.closest('div')?.classList.add('hidden');
    }
};

const initCharts = () => {
    const canvases = Array.from(document.querySelectorAll('canvas[data-chart="finance-months"]'));

    if (canvases.length === 0) {
        return;
    }

    if (!('IntersectionObserver' in window)) {
        canvases.forEach((canvas) => void loadChart(canvas));

        return;
    }

    const observer = new IntersectionObserver((entries) => {
        entries.forEach((entry) => {
            if (!entry.isIntersecting) {
                return;
            }

            observer.unobserve(entry.target);
            void loadChart(entry.target);
        });
    }, { rootMargin: '240px 0px' });

    canvases.forEach((canvas) => observer.observe(canvas));
};

window.addEventListener('dayflow:theme-changed', () => {
    chartRegistry.forEach(({ chart, applyColors }) => applyColors(chart));
});

const initRevealAnimations = () => {
    const selector = '.app-main .card, .app-main [data-reveal]';
    const elements = Array.from(document.querySelectorAll(selector)).filter((element) => {
        if (element.closest('.df-stagger, .df-rise, [data-no-reveal]')) {
            return false;
        }

        if (element.parentElement?.closest('.card, [data-reveal]')) {
            return false;
        }

        return element.getClientRects().length > 0;
    });

    if (elements.length === 0) {
        return;
    }

    const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)');

    if (reduceMotion.matches || !('IntersectionObserver' in window)) {
        elements.forEach((element) => element.classList.add('df-reveal', 'is-revealed'));

        return;
    }

    const initialOrder = new Map(
        elements
            .filter((element) => {
                const rect = element.getBoundingClientRect();

                return rect.top < window.innerHeight && rect.bottom > 0;
            })
            .map((element, index) => [element, index]),
    );

    elements.forEach((element) => element.classList.add('df-reveal'));
    document.documentElement.classList.add('df-reveal-ready');

    const observer = new IntersectionObserver((entries) => {
        const entering = entries.filter((entry) => entry.isIntersecting);

        entering.forEach((entry, index) => {
            const delay = initialOrder.has(entry.target)
                ? initialOrder.get(entry.target) * 60
                : Math.min(index, 5) * 60;

            entry.target.style.setProperty('--df-reveal-delay', `${delay}ms`);
            entry.target.classList.add('is-revealed');
            observer.unobserve(entry.target);
        });
    }, { rootMargin: '0px 0px -6% 0px', threshold: 0.06 });

    elements.forEach((element) => observer.observe(element));

    reduceMotion.addEventListener?.('change', (event) => {
        if (! event.matches) {
            return;
        }

        observer.disconnect();
        elements.forEach((element) => element.classList.add('is-revealed'));
    });
};

const runWhenReady = (callback) => {
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', callback, { once: true });

        return;
    }

    callback();
};

runWhenReady(initCharts);
runWhenReady(initRevealAnimations);

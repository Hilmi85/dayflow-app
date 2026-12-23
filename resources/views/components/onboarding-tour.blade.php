@if (auth()->user()?->onboarding_completed_at === null)
    <div
        x-data="{
            ready: false,
            step: 1,
            totalSteps: 3,
            submitting: false,
            focusables() {
                return [...$refs.dialog.querySelectorAll('button, [href], input, select, textarea, [tabindex]:not([tabindex=\'-1\'])')]
                    .filter((el) => !el.hasAttribute('disabled') && el.offsetParent !== null);
            },
            firstFocusable() { return this.focusables()[0]; },
            lastFocusable() { return this.focusables().slice(-1)[0]; },
            nextFocusable() { return this.focusables()[this.focusables().indexOf(document.activeElement) + 1] || this.firstFocusable(); },
            prevFocusable() { return this.focusables()[this.focusables().indexOf(document.activeElement) - 1] || this.lastFocusable(); },
        }"
        x-init="$nextTick(() => { ready = true; $nextTick(() => $refs.dialog.focus()); })"
        x-on:keydown.tab.prevent="$event.shiftKey || nextFocusable().focus()"
        x-on:keydown.shift.tab.prevent="prevFocusable().focus()"
        x-on:keydown.escape.window="if (!submitting) $refs.completeForm.requestSubmit()"
        :aria-labelledby="'onboarding-title-' + step"
        :aria-describedby="'onboarding-description-' + step"
        class="fixed inset-0 z-50 flex items-end justify-center overflow-y-auto bg-slate-950/60 px-4 pb-4 pt-16 backdrop-blur-sm transition-opacity duration-200 sm:items-center sm:p-6"
        :class="ready ? 'opacity-100' : 'opacity-0'"
        role="dialog"
        aria-modal="true"
    >
        <form
            x-ref="completeForm"
            method="POST"
            action="{{ route('onboarding.complete') }}"
            x-on:submit="submitting = true"
            class="hidden"
        >
            @csrf
        </form>

        <div
            x-ref="dialog"
            tabindex="-1"
            class="card relative my-auto w-full max-w-[30rem] overflow-hidden text-start shadow-2xl outline-none transition-all duration-300 ease-out"
            :class="ready ? 'translate-y-0 opacity-100 sm:scale-100' : 'translate-y-3 opacity-0 sm:scale-95'"
        >
            <div class="h-1 w-full bg-surface-subtle">
                <div class="h-full bg-accent transition-all duration-300" :style="`width: ${(step / totalSteps) * 100}%`"></div>
            </div>

            <div class="px-5 pb-5 pt-5 sm:px-7 sm:pb-6 sm:pt-6">
                <div class="flex items-center justify-between gap-4">
                    <span class="inline-flex items-center gap-1.5 rounded-full bg-accent-soft px-2.5 py-1 text-[11px] font-semibold text-accent-soft-ink">
                        <x-icon name="sparkles" class="h-3.5 w-3.5" />
                        Quick tour
                    </span>
                    <button
                        type="submit"
                        form="onboarding-complete-form"
                        :disabled="submitting"
                        class="inline-flex min-h-8 items-center rounded-md px-2 text-xs font-semibold text-ink-muted transition hover:bg-surface-subtle hover:text-ink disabled:cursor-wait disabled:opacity-60"
                    >
                        Skip tour
                    </button>
                </div>

                <!-- Step 1: welcome -->
                <div x-show="step === 1" class="mt-6">
                    <div class="flex h-14 w-14 items-center justify-center rounded-2xl bg-accent-soft text-accent-soft-ink">
                        <x-icon name="sparkles" class="h-7 w-7" />
                    </div>
                    <p class="mt-5 text-[11px] font-semibold uppercase tracking-[0.16em] text-accent">Welcome to Dayflow</p>
                    <h2 id="onboarding-title-1" class="mt-1.5 break-words text-2xl font-semibold tracking-tight text-ink">Hi, {{ auth()->user()->name }}. Let's get you settled.</h2>
                    <p id="onboarding-description-1" class="mt-2.5 text-sm leading-relaxed text-ink-muted">Your tasks, money, notes, and plans now live in one calm place. Take a 30-second look around, then jump right in.</p>

                    <div class="mt-5 flex flex-wrap gap-2">
                        <span class="rounded-full bg-surface-muted px-2.5 py-1 text-[11px] font-medium text-ink-muted">Daily overview</span>
                        <span class="rounded-full bg-surface-muted px-2.5 py-1 text-[11px] font-medium text-ink-muted">Finance</span>
                        <span class="rounded-full bg-surface-muted px-2.5 py-1 text-[11px] font-medium text-ink-muted">Notes</span>
                        <span class="rounded-full bg-surface-muted px-2.5 py-1 text-[11px] font-medium text-ink-muted">Projects</span>
                        <span class="rounded-full bg-surface-muted px-2.5 py-1 text-[11px] font-medium text-ink-muted">Subscriptions</span>
                    </div>
                </div>

                <!-- Step 2: feature map -->
                <div x-show="step === 2" x-cloak class="mt-6">
                    <div class="flex h-14 w-14 items-center justify-center rounded-2xl bg-accent-soft text-accent-soft-ink">
                        <x-icon name="layout-dashboard" class="h-7 w-7" />
                    </div>
                    <p class="mt-5 text-[11px] font-semibold uppercase tracking-[0.16em] text-accent">How Dayflow works</p>
                    <h2 id="onboarding-title-2" class="mt-1.5 text-2xl font-semibold tracking-tight text-ink">Everything has a home.</h2>
                    <p id="onboarding-description-2" class="mt-2.5 text-sm leading-relaxed text-ink-muted">A few simple spaces, all connected by the dashboard.</p>

                    <ul class="mt-4 space-y-2">
                        <li class="flex items-start gap-3 rounded-xl border border-line-subtle bg-surface-muted/60 p-2.5">
                            <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-success-soft text-success-soft-ink">
                                <x-icon name="wallet" class="h-4 w-4" />
                            </span>
                            <div class="min-w-0">
                                <p class="text-sm font-semibold text-ink">Finance</p>
                                <p class="mt-0.5 text-xs leading-snug text-ink-muted">Track income, expenses, and monthly budgets.</p>
                            </div>
                        </li>
                        <li class="flex items-start gap-3 rounded-xl border border-line-subtle bg-surface-muted/60 p-2.5">
                            <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-warning-soft text-warning-soft-ink">
                                <x-icon name="notebook-pen" class="h-4 w-4" />
                            </span>
                            <div class="min-w-0">
                                <p class="text-sm font-semibold text-ink">Notes</p>
                                <p class="mt-0.5 text-xs leading-snug text-ink-muted">Capture ideas, links, and reminders with tags.</p>
                            </div>
                        </li>
                        <li class="flex items-start gap-3 rounded-xl border border-line-subtle bg-surface-muted/60 p-2.5">
                            <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-accent-soft text-accent-soft-ink">
                                <x-icon name="folder-kanban" class="h-4 w-4" />
                            </span>
                            <div class="min-w-0">
                                <p class="text-sm font-semibold text-ink">Projects &amp; tasks</p>
                                <p class="mt-0.5 text-xs leading-snug text-ink-muted">Plan work and track progress from to-do to done.</p>
                            </div>
                        </li>
                        <li class="flex items-start gap-3 rounded-xl border border-line-subtle bg-surface-muted/60 p-2.5">
                            <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-surface-subtle text-ink-muted">
                                <x-icon name="repeat" class="h-4 w-4" />
                            </span>
                            <div class="min-w-0">
                                <p class="text-sm font-semibold text-ink">Subscriptions</p>
                                <p class="mt-0.5 text-xs leading-snug text-ink-muted">Keep upcoming payments and renewals in view.</p>
                            </div>
                        </li>
                    </ul>
                </div>

                <!-- Step 3: ready -->
                <div x-show="step === 3" x-cloak class="mt-6">
                    <div class="flex h-14 w-14 items-center justify-center rounded-2xl bg-success-soft text-success-soft-ink">
                        <x-icon name="check-check" class="h-7 w-7" />
                    </div>
                    <p class="mt-5 text-[11px] font-semibold uppercase tracking-[0.16em] text-accent">All set</p>
                    <h2 id="onboarding-title-3" class="mt-1.5 text-2xl font-semibold tracking-tight text-ink">Ready when you are.</h2>
                    <p id="onboarding-description-3" class="mt-2.5 text-sm leading-relaxed text-ink-muted">Start with one small step — log a transaction, create a task, or write your first note.</p>

                    <div class="mt-5 flex items-start gap-3 rounded-xl border border-line-subtle bg-surface-muted/60 p-3">
                        <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-accent-soft text-accent-soft-ink">
                            <x-icon name="plus" class="h-4 w-4" />
                        </span>
                        <p class="text-xs leading-relaxed text-ink-muted">
                            <span class="font-semibold text-ink">Tip:</span> use the <span class="font-semibold text-ink">Create</span> button at the top of your dashboard to add anything quickly.
                        </p>
                    </div>
                </div>

                <div class="mt-6 flex flex-col-reverse gap-3 border-t border-line-subtle pt-4 sm:flex-row sm:items-center sm:justify-between">
                    <div class="flex items-center gap-1.5" aria-hidden="true">
                        <span class="h-1.5 rounded-full transition-all duration-200" :class="step === 1 ? 'w-5 bg-accent' : 'w-1.5 bg-line-strong'"></span>
                        <span class="h-1.5 rounded-full transition-all duration-200" :class="step === 2 ? 'w-5 bg-accent' : 'w-1.5 bg-line-strong'"></span>
                        <span class="h-1.5 rounded-full transition-all duration-200" :class="step === 3 ? 'w-5 bg-accent' : 'w-1.5 bg-line-strong'"></span>
                        <span class="ms-1 text-[11px] font-medium text-ink-muted" x-text="`Step ${step} of ${totalSteps}`"></span>
                    </div>

                    <div class="flex items-center gap-2">
                        <button
                            type="button"
                            x-show="step > 1"
                            x-cloak
                            x-on:click="step--"
                            class="inline-flex min-h-10 items-center justify-center gap-1.5 rounded-lg border border-line bg-surface px-3.5 text-sm font-semibold text-ink transition hover:border-line-strong hover:bg-surface-subtle focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-500 focus-visible:ring-offset-2 focus-visible:ring-offset-surface"
                        >
                            <x-icon name="arrow-left" class="h-4 w-4" />
                            Back
                        </button>

                        <button
                            type="button"
                            x-show="step < totalSteps"
                            x-on:click="step++"
                            class="inline-flex min-h-10 flex-1 items-center justify-center gap-1.5 rounded-lg bg-primary px-4 text-sm font-semibold text-white shadow-sm transition hover:bg-primary-hover focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-500 focus-visible:ring-offset-2 focus-visible:ring-offset-surface sm:flex-none"
                        >
                            Next
                            <x-icon name="arrow-right" class="h-4 w-4" />
                        </button>

                        <button
                            type="submit"
                            form="onboarding-complete-form"
                            x-show="step === totalSteps"
                            x-cloak
                            :disabled="submitting"
                            class="inline-flex min-h-10 flex-1 items-center justify-center gap-1.5 rounded-lg bg-primary px-4 text-sm font-semibold text-white shadow-sm transition hover:bg-primary-hover focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-500 focus-visible:ring-offset-2 focus-visible:ring-offset-surface disabled:cursor-wait disabled:opacity-70 sm:flex-none"
                        >
                            <span x-text="submitting ? 'Opening...' : 'Start exploring'"></span>
                            <x-icon name="check" class="h-4 w-4" />
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endif

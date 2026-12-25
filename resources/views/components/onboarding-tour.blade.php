@if (auth()->user()?->onboarding_completed_at === null)
    @php
        $tourSteps = [
            [
                'selector' => 'nav-dashboard',
                'placement' => 'right',
                'tone' => 'accent',
                'icon' => 'layout-dashboard',
                'kicker' => 'Dashboard',
                'title' => 'Your home base',
                'body' => "See today's tasks, money, notes, and upcoming bills in one calm overview.",
            ],
            [
                'selector' => 'nav-finance',
                'placement' => 'right',
                'tone' => 'success',
                'icon' => 'wallet',
                'kicker' => 'Finance',
                'title' => 'Know where your money goes',
                'body' => 'Record income and expenses, then keep budgets and cash flow at a glance.',
            ],
            [
                'selector' => 'nav-projects',
                'placement' => 'right',
                'tone' => 'accent',
                'icon' => 'folder-kanban',
                'kicker' => 'Projects',
                'title' => 'Turn plans into progress',
                'body' => 'Group tasks inside projects and see what is to do, in progress, or done.',
            ],
            [
                'selector' => 'nav-notes',
                'placement' => 'right',
                'tone' => 'warning',
                'icon' => 'book-open',
                'kicker' => __('Notes'),
                'title' => 'Keep useful notes close',
                'body' => 'Save ideas, links, and reminders in notes, organized with categories and tags.',
            ],
            [
                'selector' => 'nav-subscriptions',
                'placement' => 'right',
                'tone' => 'neutral',
                'icon' => 'repeat',
                'kicker' => 'Subscriptions',
                'title' => 'Stay ahead of recurring bills',
                'body' => 'Track renewals, prices, and next payment dates so nothing slips through.',
            ],
            [
                'selector' => 'quick-create',
                'placement' => 'bottom',
                'tone' => 'accent',
                'icon' => 'plus',
                'kicker' => 'Quick create',
                'title' => 'Add anything from here',
                'body' => 'Use Create to quickly add a project, transaction, note, or subscription whenever you need.',
            ],
        ];

        $tourTones = [
            'accent' => 'bg-accent-soft text-accent-soft-ink',
            'success' => 'bg-success-soft text-success-soft-ink',
            'warning' => 'bg-warning-soft text-warning-soft-ink',
            'neutral' => 'bg-surface-subtle text-ink-muted',
        ];
    @endphp

    <div
        x-data="onboardingTour"
        x-cloak
        x-on:keydown.escape.window="if (! submitting) $refs.completeForm.requestSubmit()"
        x-on:keydown.tab.prevent="if ($event.shiftKey) focusPrevious(); else focusNext();"
        x-on:wheel.prevent
        class="fixed inset-0 z-50"
    >
        <form
            x-ref="completeForm"
            id="onboarding-complete-form"
            method="POST"
            action="{{ route('onboarding.complete') }}"
            x-on:submit="submitting = true"
            class="hidden"
        >
            @csrf
        </form>

        <!-- Spotlight ring and dimmed backdrop -->
        <div
            class="pointer-events-none fixed rounded-xl border-2 border-brand-400 shadow-[0_0_0_9999px_rgba(2,6,23,0.62)] transition-all duration-200 ease-out"
            :class="ready && hasTarget ? 'opacity-100' : 'opacity-0'"
            :style="spotlightStyle"
            aria-hidden="true"
        ></div>

        <!-- Small tutorial card anchored beside the highlighted element -->
        <div
            x-ref="tooltip"
            tabindex="-1"
            role="dialog"
            aria-modal="true"
            :aria-labelledby="'onboarding-title-' + index"
            :aria-describedby="'onboarding-description-' + index"
            :class="ready ? 'opacity-100' : 'opacity-0'"
            :style="tooltipStyle"
            class="fixed z-10 w-[min(20rem,calc(100vw-2rem))] rounded-2xl border border-line bg-surface p-4 text-start shadow-2xl outline-none transition-all duration-200 ease-out"
        >
            <!-- Pointer arrow -->
            <div
                x-show="hasTarget"
                class="absolute h-3 w-3 rotate-45 border-line bg-surface"
                :class="{
                    '-left-1.5 border-b border-l': placement === 'right',
                    '-right-1.5 border-t border-r': placement === 'left',
                    '-top-1.5 border-l border-t': placement === 'bottom',
                    '-bottom-1.5 border-b border-r': placement === 'top',
                }"
                :style="arrowStyle"
                aria-hidden="true"
            ></div>

            <div class="flex items-center justify-between gap-3">
                <span class="inline-flex items-center gap-1.5 rounded-full bg-accent-soft px-2 py-0.5 text-[10px] font-semibold text-accent-soft-ink">
                    <x-icon name="sparkles" class="h-3 w-3" />
                    {{ __('Quick tour') }}
                </span>
                <button
                    type="submit"
                    form="onboarding-complete-form"
                    :disabled="submitting"
                    class="inline-flex min-h-7 items-center rounded-md px-1.5 text-[11px] font-semibold text-ink-muted transition hover:bg-surface-subtle hover:text-ink disabled:cursor-wait disabled:opacity-60"
                >
                    {{ __('Skip') }}
                </button>
            </div>

            <!-- Segmented progress -->
            <div class="mt-3 flex items-center gap-1" aria-hidden="true">
                <template x-for="(step, stepIndex) in steps" :key="stepIndex">
                    <span class="h-1 flex-1 rounded-full transition-colors duration-200" :class="stepIndex <= index ? 'bg-accent' : 'bg-surface-subtle'"></span>
                </template>
            </div>

            @foreach ($tourSteps as $stepIndex => $step)
                <div
                    x-show="index === {{ $stepIndex }}"
                    @if ($stepIndex > 0) x-cloak @endif
                    data-tour-step="{{ $step['selector'] }}"
                    data-placement="{{ $step['placement'] }}"
                    class="mt-3"
                >
                    <div class="flex items-start gap-2.5">
                        <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg {{ $tourTones[$step['tone']] }}">
                            <x-icon :name="$step['icon']" class="h-4 w-4" />
                        </span>
                        <div class="min-w-0">
                            <p class="text-[10px] font-semibold uppercase tracking-[0.14em] text-accent">{{ __($step['kicker']) }}</p>
                            <h2 id="onboarding-title-{{ $stepIndex }}" class="mt-0.5 text-sm font-semibold tracking-tight text-ink">{{ __($step['title']) }}</h2>
                        </div>
                    </div>
                    <p id="onboarding-description-{{ $stepIndex }}" class="mt-2.5 text-xs leading-relaxed text-ink-muted">{{ __($step['body']) }}</p>
                </div>
            @endforeach

            <div class="mt-4 flex items-center justify-between gap-2 border-t border-line-subtle pt-3">
                <span class="text-[11px] font-medium text-ink-muted" x-text="steps.length ? `${index + 1} @js(__('of')) ${steps.length}` : ''"></span>

                <div class="flex items-center gap-1.5">
                    <button
                        type="button"
                        x-show="index > 0"
                        x-cloak
                        x-on:click="previous()"
                        class="inline-flex min-h-8 items-center justify-center rounded-lg border border-line bg-surface px-2.5 text-xs font-semibold text-ink transition hover:border-line-strong hover:bg-surface-subtle focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-500 focus-visible:ring-offset-2 focus-visible:ring-offset-surface"
                    >
                        {{ __('Back') }}
                    </button>

                    <button
                        type="button"
                        x-show="index < steps.length - 1"
                        x-on:click="next()"
                        class="btn-primary inline-flex min-h-8 items-center justify-center gap-1 rounded-lg bg-primary px-3 text-xs font-semibold text-white shadow-sm transition hover:bg-primary-hover focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-500 focus-visible:ring-offset-2 focus-visible:ring-offset-surface"
                    >
                        {{ __('Next') }}
                        <x-icon name="arrow-right" class="h-3.5 w-3.5" />
                    </button>

                    <button
                        type="submit"
                        form="onboarding-complete-form"
                        x-show="index === steps.length - 1"
                        x-cloak
                        :disabled="submitting"
                        class="btn-primary inline-flex min-h-8 items-center justify-center gap-1 rounded-lg bg-primary px-3 text-xs font-semibold text-white shadow-sm transition hover:bg-primary-hover focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-500 focus-visible:ring-offset-2 focus-visible:ring-offset-surface disabled:cursor-wait disabled:opacity-70"
                    >
                        <span x-text="submitting ? @js(__('Opening...')) : @js(__('Start exploring'))"></span>
                        <x-icon name="check" class="h-3.5 w-3.5" />
                    </button>
                </div>
            </div>
        </div>
    </div>
@endif

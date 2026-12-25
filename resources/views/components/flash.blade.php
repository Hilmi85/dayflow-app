@if (session('status'))
    <div
        role="status"
        aria-live="polite"
        x-data="{ show: true }"
        x-show="show"
        x-init="setTimeout(() => show = false, 6000)"
        x-transition:enter="transition ease-out duration-220"
        x-transition:enter-start="opacity-0 translate-y-3 scale-[0.98]"
        x-transition:enter-end="opacity-100 translate-y-0 scale-100"
        x-transition:leave="transition ease-in duration-150"
        x-transition:leave-start="opacity-100 translate-y-0 scale-100"
        x-transition:leave-end="opacity-0 translate-y-2 scale-[0.98]"
        class="fixed inset-x-4 bottom-4 z-[60] flex items-start justify-between gap-3 rounded-xl border border-success-line bg-surface px-4 py-3 text-sm text-ink shadow-lg sm:inset-x-auto sm:end-6 sm:w-96"
    >
        <span class="flex items-start gap-2.5">
            <x-icon name="circle-check" class="mt-0.5 h-[18px] w-[18px] text-success" />
            <span class="pt-0.5">{{ session('status') }}</span>
        </span>
        <button
            type="button"
            @click="show = false"
            class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-md bg-surface-muted text-ink-muted transition hover:bg-surface-subtle hover:text-ink focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-500"
            aria-label="{{ __('Dismiss message') }}"
        >
            <x-icon name="x" class="h-4 w-4" />
        </button>
    </div>
@endif

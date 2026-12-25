<button
    type="button"
    x-data="themeToggle"
    @click="toggle()"
    class="theme-switch inline-flex h-9 w-9 items-center justify-center rounded-lg border border-line/80 bg-surface-muted/80 text-ink-muted shadow-sm transition hover:bg-accent-soft hover:text-accent-soft-ink focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-500 focus-visible:ring-offset-2 focus-visible:ring-offset-surface"
    aria-label="{{ __('Toggle color theme') }}"
    :title="dark ? @js(__('Switch to light mode')) : @js(__('Switch to dark mode'))"
    {{ $attributes }}
>
    <span class="relative flex h-[18px] w-[18px] items-center justify-center" aria-hidden="true">
        <x-icon name="sun" class="absolute h-[18px] w-[18px] rotate-0 scale-100 opacity-100 transition-all duration-300 ease-out dark:-rotate-90 dark:scale-0 dark:opacity-0" />
        <x-icon name="moon" class="absolute h-[18px] w-[18px] rotate-90 scale-0 opacity-0 transition-all duration-300 ease-out dark:rotate-0 dark:scale-100 dark:opacity-100" />
    </span>
</button>

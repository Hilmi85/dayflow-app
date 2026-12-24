<button
    type="button"
    x-data="themeToggle"
    @click="toggle()"
    class="inline-flex h-8 w-8 items-center justify-center rounded-md bg-surface-muted text-ink-muted transition hover:bg-surface-subtle hover:text-ink focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-500 focus-visible:ring-offset-2 focus-visible:ring-offset-surface"
    aria-label="{{ __('Toggle color theme') }}"
    :title="dark ? @js(__('Switch to light mode')) : @js(__('Switch to dark mode'))"
    {{ $attributes }}
>
    <x-icon name="sun" class="h-[18px] w-[18px] dark:hidden" />
    <x-icon name="moon" class="hidden h-[18px] w-[18px] dark:block" />
</button>

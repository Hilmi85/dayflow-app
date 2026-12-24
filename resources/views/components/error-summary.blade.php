@if ($errors->any())
    <div role="alert" class="mb-5 flex items-start gap-3 rounded-xl border border-danger-line bg-danger-soft px-4 py-3 text-sm text-danger-soft-ink">
        <x-icon name="circle-alert" class="mt-0.5 h-[18px] w-[18px]" />
        <div>
            <p class="font-medium">{{ __('Please fix the following:') }}</p>
            <ul class="mt-1 list-inside list-disc space-y-0.5">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    </div>
@endif

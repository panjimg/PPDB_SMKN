@props(['message'])
<p {{ $attributes->merge(['class' => 'mt-1 flex items-start gap-2 text-sm font-medium text-school-error']) }} role="alert">
    <svg aria-hidden="true" class="mt-0.5 h-4 w-4 shrink-0" viewBox="0 0 20 20" fill="none">
        <path d="M10 2.5 18 17H2L10 2.5Z" stroke="currentColor" stroke-width="1.7" />
        <path d="M10 7v4.5M10 14.2v.1" stroke="currentColor" stroke-linecap="round" stroke-width="1.7" />
    </svg>
    <span>{{ $message }}</span>
</p>

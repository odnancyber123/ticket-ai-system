@props([
    'variantClass' => 'bg-white text-neutral-700 border-neutral-200',
    'dotClass' => null,
])

<span {{ $attributes->merge(['class' => 'inline-flex items-center gap-1.5 px-2 py-0.5 rounded-md text-xs border whitespace-nowrap ' . $variantClass]) }}>
    @if ($dotClass)
        <span class="w-1.5 h-1.5 rounded-full shrink-0 {{ $dotClass }}" aria-hidden="true"></span>
    @endif
    <span>{{ $slot }}</span>
</span>

@props([
    'icon',
    'label',
    'href' => null,
    'disabled' => false,
    'target' => null,
    'rel' => null,
    'accent' => false,
    'testId' => null,
    'tooltip' => null,
])

@php
    $tag = filled($href) && ! $disabled ? 'a' : ($attributes->has('wire:click') ? 'button' : 'span');
    $tooltipText = $tooltip ?? $label;
@endphp

<{{ $tag }}
    @if (filled($href) && ! $disabled) href="{{ $href }}" @endif
    @if ($target) target="{{ $target }}" @endif
    @if ($rel) rel="{{ $rel }}" @endif
    {{ $attributes->class([
        'hub-doc-table__action',
        'hub-doc-table__action--icon',
        'hub-doc-table__action--accent' => $accent,
        'hub-doc-table__action--disabled' => $disabled,
    ]) }}
    aria-label="{{ $label }}"
    title="{{ $tooltipText }}"
    @if ($disabled) aria-disabled="true" @endif
    @if ($testId) data-testid="{{ $testId }}" @endif
>
    <x-hub.action-icon :icon="$icon" />
    <span class="sr-only">{{ $label }}</span>
</{{ $tag }}>
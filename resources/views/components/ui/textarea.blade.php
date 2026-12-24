@props([
    'label' => null,
    'name' => '',
    'id' => null,
    'rows' => 3,
    'placeholder' => '',
    'hint' => null,
    'error' => null,
    'required' => false,
    'disabled' => false,
])

@php
    $taId = $id ?: ($name ? 'field-' . str_replace(['[', ']', '.'], '-', $name) : 'field-' . uniqid());
    $errMsg = $error ?: ($name && $errors->has($name) ? $errors->first($name) : null);
@endphp

<div class="space-y-1.5">
    @if($label)
        <label for="{{ $taId }}" class="block text-xs font-semibold uppercase tracking-wider text-[#182B28]">
            {{ $label }} @if($required)<span class="text-[#A70000]" aria-hidden="true">*</span>@endif
        </label>
    @endif

    <textarea
        id="{{ $taId }}"
        name="{{ $name }}"
        rows="{{ $rows }}"
        placeholder="{{ $placeholder }}"
        @required($required)
        @disabled($disabled)
        aria-invalid="{{ $errMsg ? 'true' : 'false' }}"
        {{ $attributes->merge(['class' => 'mc-control' . ($errMsg ? ' mc-control-error' : '')]) }}
    >{{ trim($slot) !== '' ? $slot : old($name) }}</textarea>

    @if($errMsg)
        <p role="alert" class="text-xs font-medium text-[#A70000]">{{ $errMsg }}</p>
    @elseif($hint)
        <p class="text-xs text-[#53615D]">{{ $hint }}</p>
    @endif
</div>

@props([
    'label' => null,
    'name' => '',
    'id' => null,
    'options' => [],
    'selected' => null,
    'placeholder' => null,
    'hint' => null,
    'error' => null,
    'required' => false,
    'disabled' => false,
])

@php
    $selectId = $id ?: ($name ? 'field-' . str_replace(['[', ']', '.'], '-', $name) : 'field-' . uniqid());
    $errMsg = $error ?: ($name && $errors->has($name) ? $errors->first($name) : null);
    $currentVal = old($name, $selected);
@endphp

<div class="space-y-1.5">
    @if($label)
        <label for="{{ $selectId }}" class="block text-xs font-semibold uppercase tracking-wider text-[#182B28]">
            {{ $label }} @if($required)<span class="text-[#A70000]" aria-hidden="true">*</span>@endif
        </label>
    @endif

    <select
        id="{{ $selectId }}"
        name="{{ $name }}"
        @required($required)
        @disabled($disabled)
        aria-invalid="{{ $errMsg ? 'true' : 'false' }}"
        {{ $attributes->merge(['class' => 'mc-control' . ($errMsg ? ' mc-control-error' : '')]) }}
    >
        @if($placeholder !== null)
            <option value="">{{ $placeholder }}</option>
        @endif
        @foreach($options as $optValue => $optLabel)
            <option value="{{ $optValue }}" {{ (string) $currentVal === (string) $optValue ? 'selected' : '' }}>{{ $optLabel }}</option>
        @endforeach
        {{ $slot }}
    </select>

    @if($errMsg)
        <p role="alert" class="text-xs font-medium text-[#A70000]">{{ $errMsg }}</p>
    @elseif($hint)
        <p class="text-xs text-[#53615D]">{{ $hint }}</p>
    @endif
</div>

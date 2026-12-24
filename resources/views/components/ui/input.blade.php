@props([
    'label' => null,
    'name' => '',
    'id' => null,
    'type' => 'text',
    'value' => '',
    'placeholder' => '',
    'icon' => null,
    'hint' => null,
    'error' => null,
    'required' => false,
    'disabled' => false,
])

@php
    $inputId = $id ?: ($name ? 'field-' . str_replace(['[', ']', '.'], '-', $name) : 'field-' . uniqid());
    $errMsg = $error ?: ($name && $errors->has($name) ? $errors->first($name) : null);
@endphp

<div class="space-y-1.5">
    @if($label)
        <label for="{{ $inputId }}" class="block text-xs font-semibold uppercase tracking-wider text-[#182B28]">
            {{ $label }} @if($required)<span class="text-[#A70000]" aria-hidden="true">*</span>@endif
        </label>
    @endif

    <div class="relative">
        @if($icon)
            <i data-lucide="{{ $icon }}" aria-hidden="true" class="w-4 h-4 text-[#53615D] absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none"></i>
        @endif
        <input
            id="{{ $inputId }}"
            name="{{ $name }}"
            type="{{ $type }}"
            value="{{ old($name, $value) }}"
            placeholder="{{ $placeholder }}"
            @required($required)
            @disabled($disabled)
            aria-invalid="{{ $errMsg ? 'true' : 'false' }}"
            @if($errMsg) aria-describedby="{{ $inputId }}-error" @elseif($hint) aria-describedby="{{ $inputId }}-hint" @endif
            {{ $attributes->merge(['class' => 'mc-control' . ($icon ? ' pl-10' : '') . ($errMsg ? ' mc-control-error' : '')]) }}
        >
    </div>

    @if($errMsg)
        <p id="{{ $inputId }}-error" role="alert" class="text-xs font-medium text-[#A70000]">{{ $errMsg }}</p>
    @elseif($hint)
        <p id="{{ $inputId }}-hint" class="text-xs text-[#53615D]">{{ $hint }}</p>
    @endif
</div>

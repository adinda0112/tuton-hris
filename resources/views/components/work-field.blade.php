@props(['name', 'label', 'value' => null, 'type' => 'text'])
<div>
    <label for="{{ $name }}">{{ $label }}</label>
    <input id="{{ $name }}" name="{{ $name }}" type="{{ $type }}" value="{{ old($name, $value) }}" {{ $attributes->class('w-full') }}>
    <x-input-error :messages="$errors->get($name)" class="mt-1" />
</div>

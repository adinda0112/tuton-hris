@props(['name', 'label', 'value' => false])
<label class="check-row"><input type="hidden" name="{{ $name }}" value="0"><input type="checkbox" name="{{ $name }}" value="1" @checked(old($name, $value))> {{ $label }}</label>

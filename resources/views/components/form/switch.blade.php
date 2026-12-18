@props(['name', 'label', 'value' => false, 'help' => null, 'disabled' => false])

<div class="mb-3">
    {{-- Input hidden memastikan nilai 0 tetap terkirim saat saklar dimatikan --}}
    <input type="hidden" name="{{ $name }}" value="0">
    <div class="form-check form-switch">
        <input class="form-check-input" type="checkbox" role="switch" name="{{ $name }}" id="{{ $name }}" value="1"
               @checked((bool) old($name, $value)) @disabled($disabled)>
        <label class="form-check-label" for="{{ $name }}">{{ $label }}</label>
    </div>
    @if ($help)
        <div class="form-text">{{ $help }}</div>
    @endif
</div>

@props(['icon' => 'bi-box', 'color' => 'primary', 'label', 'value', 'sub' => null])

<div class="stat-card">
    <div class="stat-icon bg-{{ $color }}-subtle text-{{ $color }}"><i class="bi {{ $icon }}"></i></div>
    <div>
        <div class="stat-label">{{ $label }}</div>
        <div class="stat-value">{{ $value }}</div>
        @if ($sub)
            <div class="small text-muted">{{ $sub }}</div>
        @endif
    </div>
</div>

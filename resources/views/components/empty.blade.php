@props(['icon', 'title' => null])

{{-- The one empty state: an icon, a short line, and the action that fixes it. --}}
<div {{ $attributes->class('empty') }}>
    <svg class="od-icon"><use href="#i-{{ $icon }}" /></svg>
    @if ($title)
        <p class="empty-title">{{ $title }}</p>
    @endif
    <p class="empty-text">{{ $slot }}</p>
    @isset($action)
        <div class="empty-action">{{ $action }}</div>
    @endisset
</div>

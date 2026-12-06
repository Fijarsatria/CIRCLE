@props(['userId', 'name', 'photo' => false, 'size' => null])

<span {{ $attributes->class(['avatar', $size]) }} aria-hidden="true">
  <span>{{ mb_substr($name, 0, 1) }}</span>
  @if ($photo)
    <img src="/avatar/{{ $userId }}" width="80" height="80" alt="" decoding="async" data-avatar-image>
  @endif
</span>

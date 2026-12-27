<section class="profile-shortcuts" aria-label="Menu profil">
  <nav class="phone-grid" aria-label="Pintasan">
    @auth
      <button type="button" data-open="notifications"><i data-lucide="bell"></i>Notifikasi<span
          class="notification-count" data-notification-count hidden></span></button>
    @endauth
    @foreach (auth()->check() ? ['circles', 'friends', 'places', 'search'] : ['search', 'moments', 'places'] as $item)
      <a href="{{ $links[$item][2] }}" @if ($activePage === $item) aria-current="page" @endif>
        <i data-lucide="{{ $links[$item][0] }}"></i>{{ $links[$item][1] }}
        @if ($item === 'friends')
          @include('partials.nav-notification-badge', ['type' => 'friend', 'label' => 'Teman'])
        @endif
      </a>
    @endforeach
    @auth
      <button type="button" data-open="settings"><i data-lucide="settings"></i>Pengaturan</button>
    @endauth
  </nav>
  @auth
    <button class="phone-row" type="button" data-action="share"><i data-lucide="navigation"></i>Atur lokasi live<i
        data-lucide="chevron-right"></i></button>
    @if (auth()->user()->role === 'admin')
      <a class="phone-row" href="/admin"><i data-lucide="layout-dashboard"></i>Panel Admin</a>
    @endif
  @endauth
</section>

<section class="profile-shortcuts" aria-label="Menu profil">
  <h2>Aktivitas saya</h2>
  <nav class="phone-grid" aria-label="Pintasan">
    @auth
      <button type="button" data-open="notifications"><i data-lucide="bell"></i>Notifikasi<span
          class="notification-count" data-notification-count hidden></span></button>
    @endauth
    @foreach (['circles'=>['orbit','Circle'],'friends'=>['users-round','Teman'],'places'=>['bookmark','Tersimpan'],'search'=>['search','Cari']] as $item=>[$icon,$title])
      <a href="/{{ $item }}">
        <i data-lucide="{{ $icon }}"></i>{{ $title }}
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

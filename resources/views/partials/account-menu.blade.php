<details class="account-menu" data-account-menu>
  <summary class="account-trigger" aria-label="Menu akun {{ auth()->user()->name }}">
    <x-avatar :user-id="auth()->id()" :name="auth()->user()->name" :photo="(bool) auth()->user()->avatar_path" size="small" data-account-avatar />
    <span class="account-name">{{ auth()->user()->name }}</span>
    <x-nav-icon name="chevrons-up-down" />
  </summary>
  <div class="account-dropdown">
    @if (auth()->user()->role === 'admin')
      <a href="/admin"><i data-lucide="layout-dashboard" aria-hidden="true"></i>Panel Admin</a>
    @endif
    @if (request()->is('admin'))
      <a href="/map"><i data-lucide="house" aria-hidden="true"></i>Kembali ke aplikasi</a>
    @endif
    <a href="/profile"><i data-lucide="user-round" aria-hidden="true"></i>Profil</a>
    <a href="/friends"><i data-lucide="user-round-plus" aria-hidden="true"></i>Temukan teman
      @include('partials.nav-notification-badge', ['type' => 'friend', 'label' => 'Temukan teman'])
    </a>
    <a href="/places"><i data-lucide="bookmark" aria-hidden="true"></i>Tersimpan</a>
    <button type="button" data-account-stop data-action="stop-share" hidden>
      <i data-lucide="pause" aria-hidden="true"></i>Hentikan berbagi lokasi
    </button>
    {{-- Logout memakai POST dengan token CSRF karena mengubah sesi akun. --}}
    <form method="POST" action="/logout">
      @csrf
      <button type="submit" class="account-logout"><i data-lucide="log-out" aria-hidden="true"></i>Keluar</button>
    </form>
  </div>
</details>

@extends('layouts.base')
@section('title', 'Admin · CIRCLE')
{{-- PIC Azizah (FR16). AdminController::index mengirim $users, $reports, $stats, dan $logs. --}}
@section('body')
  <div class="admin-shell">
    <aside class="admin-sidebar"><x-logo /><span class="nav-label">Administrasi</span>
      <nav aria-label="Navigasi admin"><a href="#overview" class="nav-link" aria-current="location"><i
            data-lucide="layout-dashboard"></i>Ringkasan</a><a href="#reports" class="nav-link"><i
            data-lucide="flag"></i>Laporan <span class="count">{{ $stats['reports'] }}</span></a><a href="#users"
          class="nav-link"><i data-lucide="users-round"></i>Pengguna</a>
        <a href="#venues" class="nav-link"><i data-lucide="store"></i>Tempat <span class="count">{{ $venues->where('status','pending')->count() }}</span></a>
        <a href="#public-moments" class="nav-link"><i data-lucide="images"></i>Momen publik</a><a href="#audit" class="nav-link"><i
            data-lucide="history"></i>Log tindakan</a></nav>
      <div class="rail-bottom">
        <a class="nav-link" href="/map"><i data-lucide="arrow-left"></i>Kembali ke aplikasi</a>
        <form method="post" action="/logout">@csrf
          <button class="nav-link"><i data-lucide="log-out"></i>Keluar</button>
        </form>
      </div>
    </aside>
    <main id="main" class="admin-main" tabindex="-1">
      <header class="admin-header"><span>CIRCLE <i data-lucide="chevron-right"></i><strong>Admin</strong></span>
        <div class="header-actions">
          <a href="/notifications" class="icon-btn notification-trigger" aria-label="Notifikasi">
            <i data-lucide="bell"></i>
            <span class="notification-count" data-notification-count aria-hidden="true" hidden></span>
          </a>
          <a href="/settings" class="icon-btn" aria-label="Pengaturan"><i data-lucide="settings"></i></a>
          @include('partials.account-menu')
        </div>
      </header>
      <div class="admin-content">
        <section class="page-intro" id="overview">
          <div>
            <h1>Ringkasan admin</h1>
            <p class="muted">Moderasi dan aktivitas CIRCLE · {{ now()->locale('id')->translatedFormat('d F Y') }}</p>
          </div>
          <nav class="moment-feed-switch" aria-label="Periode aktivitas momen">
            @foreach ([7, 28] as $period)
              <a href="{{ request()->fullUrlWithQuery(['days' => $period]) }}#overview"
                @if ($period === $periodDays) aria-current="page" @endif>{{ $period }} hari</a>
            @endforeach
          </nav>
        </section>
        @if ($errors->any())
          <div class="form-error" role="alert">{{ $errors->first() }}</div>
        @endif
        <div class="stats-grid">
          {{-- Kartu ringkasan membaca hitungan tabel yang dibuat controller. --}}
          @foreach ([['users', 'users-round', 'Pengguna terdaftar'], ['circles', 'orbit', 'Circle dibuat'], ['moments', 'images', 'Momen aktif · 24 jam'], ['reports', 'flag', 'Laporan terbuka']] as [$key, $icon, $label])
            <article class="stat-card"><i
                data-lucide="{{ $icon }}"></i><span>{{ $label }}</span><strong>{{ $stats[$key] }}</strong>
            </article>
          @endforeach
        </div>
        @include('partials.admin-insights')
        <section class="admin-panel" id="reports">
          <div class="section-heading">
            <div>
              <h2>Antrean laporan</h2>
              <p class="muted small-text">Selesaikan dengan alasan yang dapat ditelusuri.</p>
            </div><span class="badge-soft">{{ $stats['reports'] }} terbuka</span>
          </div>
          <div class="table-responsive">
            <table class="table admin-table">
              <thead>
                <tr>
                  <th>ID dan pelapor</th>
                  <th>Sasaran dan alasan laporan</th>
                  <th>Status</th>
                  <th>Tindakan</th>
                </tr>
              </thead>
              <tbody>
                @forelse($reports as $report)
                  <tr id="report-{{ $report->id }}">
                    <td><strong>#{{ $report->id }}</strong><small>{{ $report->reporter }}</small></td>
                    <td>
                      <strong>{{ $report->reported_name ? 'Akun · ' . $report->reported_name : ($report->caption ? 'Momen · ' . \Illuminate\Support\Str::limit($report->caption, 100) : 'Sasaran sudah tidak tersedia') }}</strong>
                      <small>{{ $report->reason }}</small>
                    </td>
                    <td><span
                        class="badge-soft {{ $report->state === 'open' ? 'warning' : '' }}">{{ $report->state === 'open' ? 'Terbuka' : 'Selesai' }}</span>
                    </td>
                    <td>
                      @if ($report->state === 'open')
                        <button class="btn-light small-btn" data-admin-report="{{ $report->id }}"
                          data-report-action="{{ $report->reported_status === 'active' ? 'suspend' : ($report->moment_status === 'published' ? 'hide' : '') }}">Tinjau
                          laporan</button>
                      @else<small>{{ $report->resolution }}</small>
                      @endif
                    </td>
                  </tr>
                @empty<tr>
                    <td colspan="4">
                      <div class="table-empty"><i data-lucide="circle-check"></i><strong>Belum ada
                          laporan.</strong><span>Laporan baru akan muncul di sini.</span></div>
                    </td>
                  </tr>
                @endforelse
              </tbody>
            </table>
          </div>
        </section>
        @include('partials.admin-venues')
        <section class="admin-panel" id="users">
          <div class="section-heading">
            <div>
              <h2>Pengguna</h2>
              <p class="muted small-text">Edit profil dasar, batasi akses, atau hapus akses akun.</p>
            </div>
            <label class="table-search"><i data-lucide="search"></i>
              <input id="admin-search" placeholder="Cari nama pengguna…" aria-label="Cari nama pengguna"></label>
          </div>
          <div class="table-responsive">
            <table class="table admin-table">
              <thead>
                <tr>
                  <th>Pengguna</th>
                  <th>Level</th>
                  <th>Status</th>
                  <th>Tindakan</th>
                </tr>
              </thead>
              <tbody>
                {{-- admin.ts membuka dialog edit atau perubahan status sesuai tombol pada baris. --}}
                @foreach ($users as $user)
                  <tr data-user-row="{{ strtolower($user->name) }}">
                    <td><span class="user-cell"><span
                          class="avatar small tone-{{ $user->id % 3 }}">{{ mb_substr($user->name, 0, 1) }}</span><strong>{{ $user->name }}</strong></span>
                    </td>
                    <td>{{ $user->role === 'admin' ? 'Admin' : 'User' }}</td>
                    <td><span class="badge-soft {{ $user->status === 'active' ? 'success' : 'warning' }}">
                        {{ ['active' => 'Aktif', 'suspended' => 'Dibatasi', 'deleted' => 'Akses dihapus'][$user->status] ?? $user->status }}
                      </span>
                    </td>
                    <td>
                      @if ($user->role !== 'admin')
                        <div class="button-row">
                          @if ($user->status !== 'deleted')
                            <button type="button" class="btn-light small-btn" data-admin-edit="{{ $user->id }}"
                              data-name="{{ $user->name }}" data-bio="{{ $user->bio }}">Edit profil</button>
                          @endif
                          <button type="button" class="btn-light small-btn" data-admin-user="{{ $user->id }}"
                            data-name="{{ $user->name }}" data-status="{{ $user->status === 'active' ? 'suspended' : 'active' }}">
                            {{ $user->status === 'active' ? 'Batasi akun' : 'Aktifkan kembali' }}
                          </button>
                          @if ($user->status !== 'deleted')
                            <button type="button" class="danger-link small-btn" data-admin-user="{{ $user->id }}"
                              data-name="{{ $user->name }}" data-status="deleted">Hapus akses</button>
                          @endif
                        </div>
                      @else<span class="muted small-text">Akun pengelola</span>
                      @endif
                    </td>
                  </tr>
                @endforeach
              </tbody>
            </table>
          </div>
        </section>
        {{-- Aksi langsung memakai daftar momen yang dapat dilihat pengunjung umum. --}}
        <section class="admin-panel" id="public-moments">
          <div class="section-heading">
            <div>
              <h2>Momen publik</h2>
              <p class="muted small-text">Sembunyikan momen dari feed dan peta dengan alasan tercatat.</p>
            </div>
          </div>
          <div class="table-responsive">
            <table class="table admin-table">
              <thead>
                <tr><th>Pengguna</th><th>Momen</th><th>Tindakan</th></tr>
              </thead>
              <tbody>
                @forelse ($publicMoments as $moment)
                  <tr>
                    <td>{{ $moment->author }}</td>
                    <td>{{ \Illuminate\Support\Str::limit($moment->caption, 120) }}</td>
                    <td>
                      <button type="button" class="btn-light small-btn" data-admin-moment="{{ $moment->id }}">
                        Sembunyikan momen
                      </button>
                    </td>
                  </tr>
                @empty
                  <tr><td colspan="3">Belum ada momen publik yang terbit.</td></tr>
                @endforelse
              </tbody>
            </table>
          </div>
          {{ $publicMoments->links('pagination::bootstrap-5') }}
        </section>
        <section class="admin-panel" id="audit">
          <div class="section-heading">
            <div>
              <h2>Log tindakan admin</h2>
              <p class="muted small-text">Catatan keputusan tanpa isi pesan atau koordinat pengguna.</p>
            </div>
          </div>
          <div class="audit-list">
            @forelse($logs as $log)
              <article><i data-lucide="history"></i>
                <div><strong>{{ $log->action }} · #{{ $log->target_id }}</strong>
                  <p>{{ $log->reason }}</p><small>{{ $log->name }} · {{ $log->created_at }}</small>
                </div>
              </article>
            @empty<p class="muted">Belum ada tindakan moderasi yang dicatat.</p>
            @endforelse
          </div>
        </section>
      </div>
    </main>
  </div>
  <dialog id="admin-user-edit" class="sheet" aria-labelledby="admin-edit-heading">
    <div class="dialog-heading">
      <h2 id="admin-edit-heading">Edit profil pengguna</h2>
      <button type="button" class="icon-btn" data-close aria-label="Tutup"><i data-lucide="x"></i></button>
    </div>
    <form method="POST" id="admin-edit-form">
      @csrf
      @method('PATCH')
      <label>Nama pengguna<input name="name" required maxlength="60"></label>
      <label>Bio<textarea name="bio" maxlength="160"></textarea></label>
      <label>Alasan perubahan<textarea name="reason" minlength="5" maxlength="500" required></textarea></label>
      <p class="muted small-text">Pengguna dapat membaca alasan ini di Notifikasi.</p>
      <button class="btn-primary full">Simpan profil</button>
    </form>
  </dialog>
  {{-- admin.ts menetapkan URL form ini berdasarkan tombol laporan atau akun yang dipilih. --}}
  <dialog id="admin-action" class="sheet" aria-labelledby="admin-action-title">
    <div class="dialog-heading">
      <h2 id="admin-action-title">Tinjau laporan</h2>
      <button class="icon-btn" data-close aria-label="Tutup"><i data-lucide="x"></i></button>
    </div>
    <form method="post" id="admin-action-form">@csrf
      <div id="admin-decision">
        <label>Keputusan<select name="action">
            <option value="dismiss">Tutup laporan</option>
            <option value="hide">Sembunyikan momen yang dilaporkan</option>
            <option value="suspend">Batasi akun yang dilaporkan</option>
          </select></label>
      </div>
      <input type="hidden" name="status" id="admin-status">
      <label>Alasan keputusan
        <textarea name="reason" minlength="5" maxlength="500" required placeholder="Jelaskan pertimbangan tindakan ini"></textarea>
      </label>
      <p class="muted small-text" id="admin-action-help">Alasan keputusan dapat dibaca oleh pihak yang menerima notifikasi. Jaga kerahasiaan identitas pelapor.</p>
      <button class="btn-primary full">Simpan keputusan</button>
    </form>
  </dialog>
@endsection

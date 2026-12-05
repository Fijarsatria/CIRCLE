@extends('layouts.base')
@section('title', 'Admin · CIRCLE')
{{-- PIC Azizah (FR16). AdminController::index mengirim $users, $reports, $stats, dan $logs. --}}
@section('body')
  <div class="admin-shell">
    <aside class="admin-sidebar"><x-logo /><span class="admin-label">ADMIN WORKSPACE</span>
      <nav aria-label="Navigasi admin"><a href="#overview" class="nav-link selected"><i
            data-lucide="layout-dashboard"></i>Ringkasan</a><a href="#reports" class="nav-link"><i
            data-lucide="flag"></i>Laporan konten <span class="count">{{ $stats['reports'] }}</span></a><a href="#users"
          class="nav-link"><i data-lucide="users-round"></i>Pengguna</a>
        <a href="#public-moments" class="nav-link"><i data-lucide="images"></i>Momen publik</a><a href="#audit" class="nav-link"><i
            data-lucide="history"></i>Log tindakan</a></nav>
      <div class="rail-bottom">
        <div class="privacy-note"><i data-lucide="lock-keyhole"></i><strong>Moderasi yang terukur.</strong>
          <p>Akses admin tidak membuka lokasi presisi dan chat privat.</p>
        </div><a class="nav-link" href="/map"><i data-lucide="arrow-left"></i>Kembali ke aplikasi</a>
        <form method="post" action="/logout">@csrf
          <button class="nav-link"><i data-lucide="log-out"></i>Keluar</button>
        </form>
      </div>
    </aside>
    <main id="main" class="admin-main">
      <header class="admin-header"><span>Workspace <i data-lucide="chevron-right"></i><strong>Ringkasan</strong></span>
        <div class="header-actions">
          @include('partials.theme-control')
          @include('partials.account-menu')
        </div>
      </header>
      <div class="admin-content">
        <section class="page-intro" id="overview">
          <div><span class="eyebrow">KELOLA DENGAN KEPEDULIAN</span>
            <h1>Panel Admin CIRCLE</h1>
            <p class="muted">Kelola pengguna, moderasi momen, dan tinjau riwayat tindakan.</p>
          </div><span class="badge-soft">{{ now()->locale('id')->translatedFormat('d F Y') }}</span>
        </section>
        @if ($errors->any())
          <div class="form-error" role="alert">{{ $errors->first() }}</div>
        @endif
        <div class="stats-grid">
          {{-- Kartu ringkasan membaca hitungan tabel yang dibuat controller. --}}
          @foreach ([['users', 'users-round', 'Pengguna terdaftar'], ['circles', 'orbit', 'Circle dibuat'], ['moments', 'images', 'Momen terbit'], ['reports', 'flag', 'Laporan terbuka']] as [$key, $icon, $label])
            <article class="stat-card"><i
                data-lucide="{{ $icon }}"></i><span>{{ $label }}</span><strong>{{ $stats[$key] }}</strong><small>{{ $key === 'reports' ? 'Perlu ditinjau sesuai konteks' : 'Total pada database lokal' }}</small>
            </article>
          @endforeach
        </div>
        <div class="admin-notice"><i data-lucide="shield-check"></i>
          <div><strong>Privasi tetap jadi batas.</strong>
            <p>Admin dapat meninjau momen publik dan teks momen yang dilaporkan.</p>
          </div>
        </div>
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
                  <th>Konten dan alasan laporan</th>
                  <th>Status</th>
                  <th>Tindakan</th>
                </tr>
              </thead>
              <tbody>
                @forelse($reports as $report)
                  <tr>
                    <td><strong>#{{ $report->id }}</strong><small>{{ $report->reporter }}</small></td>
                    <td>
                      <strong>{{ \Illuminate\Support\Str::limit($report->caption, 100) }}</strong><small>{{ $report->reason }}</small>
                    </td>
                    <td><span
                        class="badge-soft {{ $report->state === 'open' ? 'warning' : '' }}">{{ $report->state === 'open' ? 'Terbuka' : 'Selesai' }}</span>
                    </td>
                    <td>
                      @if ($report->state === 'open')
                        <button class="btn-light small-btn" data-admin-report="{{ $report->id }}">Tinjau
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
        <footer class="app-footer">CIRCLE ADMIN <span>Tindakan kecil, dampak yang berarti.</span></footer>
      </div>
    </main>
  </div>
  <dialog id="admin-user-edit" class="sheet">
    <div class="dialog-heading">
      <h2>Edit profil pengguna</h2>
      <button type="button" class="icon-btn" data-close aria-label="Tutup"><i data-lucide="x"></i></button>
    </div>
    <form method="POST" id="admin-edit-form">
      @csrf
      @method('PATCH')
      <label>Nama pengguna<input name="name" required maxlength="60"></label>
      <label>Bio<textarea name="bio" maxlength="160"></textarea></label>
      <label>Alasan perubahan<textarea name="reason" minlength="5" maxlength="500" required></textarea></label>
      <button class="btn-primary full">Simpan profil</button>
    </form>
  </dialog>
  {{-- admin.ts menetapkan URL form ini berdasarkan tombol laporan atau akun yang dipilih. --}}
  <dialog id="admin-action" class="sheet">
    <div class="dialog-heading">
      <h2 id="admin-action-title">Tinjau laporan</h2>
      <button class="icon-btn" data-close aria-label="Tutup"><i data-lucide="x"></i></button>
    </div>
    <form method="post" id="admin-action-form">@csrf
      <div id="admin-decision">
        <label>Keputusan<select name="action">
            <option value="dismiss">Tutup laporan tanpa menyembunyikan</option>
            <option value="hide">Sembunyikan momen yang dilaporkan</option>
          </select></label>
      </div>
      <input type="hidden" name="status" id="admin-status">
      <label>Alasan keputusan
        <textarea name="reason" minlength="5" maxlength="500" required placeholder="Jelaskan pertimbangan tindakan ini"></textarea>
      </label>
      <p class="muted small-text">Tindakan dan alasan akan masuk ke log admin.</p>
      <button class="btn-primary full">Simpan keputusan</button>
    </form>
  </dialog>
@endsection

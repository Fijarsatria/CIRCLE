<div class="insights">
  <section class="admin-panel">
    <h2>Momen dibagikan</h2>
    <p class="muted small-text">{{ $days->sum() }} unggahan dalam {{ $periodDays }} hari terakhir</p>
    <div class="trend" data-days="{{ $periodDays }}" tabindex="0" role="region" aria-label="Jumlah unggahan per hari">
      @foreach($days as $date=>$total)
        <div title="{{ $date }} · {{ $total }} unggahan"><b>{{ $total }}</b>
          <i style="height:{{ 100 * $total / max(1,$days->max()) }}px"></i>
          <span>{{ $date }}</span>
        </div>
      @endforeach
    </div>
  </section>
  <section class="admin-panel">
    <h2>Antrean laporan</h2>
    @php
      $accountReports = $reports->where('state', 'open')->whereNotNull('reported_user_id')->count();
      $momentReports = $stats['reports'] - $accountReports;
      $momentShare = 100 * $momentReports / max(1, $stats['reports']);
    @endphp
    <div class="report-summary">
      <a href="#reports" class="report-ring" style="--share: {{ $momentShare }}%"
        aria-label="Tinjau {{ $stats['reports'] }} laporan terbuka">
        <strong>{{ $stats['reports'] }}</strong>
      </a>
      <ul>
        <li>Momen · {{ $momentReports }}</li>
        <li>Akun · {{ $accountReports }}</li>
      </ul>
    </div>
  </section>
</div>

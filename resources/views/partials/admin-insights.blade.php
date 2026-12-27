<div class="insights">
  <section class="admin-panel">
    <h2>Aktivitas momen</h2>
    <p class="muted small-text">{{ $days->sum() }} unggahan dalam 7 hari terakhir</p>
    <div class="trend">
      @foreach($days as $date=>$total)
        <div><b>{{ $total }}</b>
          <i style="height:{{ 100 * $total / max(1,$days->max()) }}px"></i>
          <span>{{ $date }}</span>
        </div>
      @endforeach
    </div>
  </section>
  <section class="admin-panel">
    <h2>Tempat di peta</h2>
    <p class="muted small-text">{{ $categories->sum() }} tempat terbit · {{ $ratings }} penilaian masuk</p>
    <div class="category-bars">
      @forelse($categories as $category=>$total)
        <div><span>{{ $category }}</span><meter min="0" max="{{ $categories->max() }}" value="{{ $total }}"></meter><b>{{ $total }}</b></div>
      @empty
        <p>Belum ada tempat yang terbit.</p>
      @endforelse
    </div>
  </section>
</div>
<section class="admin-panel" id="venues">
  <div class="section-heading">
    <h2>Moderasi tempat</h2><span class="badge-soft">{{ $venues->where('status','pending')->count() }} menunggu</span>
  </div>
  @foreach(['pending'=>'Pengajuan baru','published'=>'Terbit','hidden'=>'Disembunyikan','rejected'=>'Ditolak'] as $state=>$label)
    @php($group = $venues->where('status',$state))
    @continue($group->isEmpty())
    <details class="venue-review" @if($state==='pending') open @endif>
      <summary>{{ $label }} · {{ $group->count() }}</summary>
      @foreach($group as $item)
        <article>
          <a target="_blank" rel="noopener noreferrer" href="{{ $item->credit_url ?: '/api/venues/'.$item->id.'/photo' }}">
            <img data-venue-image src="{{ $item->photo_url ?: '/api/venues/'.$item->id.'/photo' }}" referrerpolicy="no-referrer" loading="lazy" alt="{{ $item->name }}">
          </a>
          <div>
            <strong>{{ $item->name }}</strong>
            <p class="small-text muted">{{ $item->is_business ? 'Usaha lokal · ' : '' }}{{ $item->category }} · {{ $item->owner_id ? 'Pengaju #'.$item->owner_id : 'Direktori Bandung' }}</p>
            <a target="_blank" rel="noopener noreferrer" class="text-link" href="https://www.google.com/maps/search/?api=1&query={{ $item->latitude }},{{ $item->longitude }}">{{ $item->address }} ↗</a>
          </div>
          <div class="button-row">
            @foreach(match($state) {'pending'=>['published'=>'Terbitkan','rejected'=>'Tolak'],'published'=>['hidden'=>'Sembunyikan'],'hidden'=>['published'=>'Pulihkan'],default=>[]} as $status=>$action)
              <button class="btn-light" data-review-venue="{{ $item->id }}" title="{{ $action }} {{ $item->name }}" data-status="{{ $status }}">{{ $action }}</button>
            @endforeach
          </div>
        </article>
      @endforeach
    </details>
  @endforeach
</section>

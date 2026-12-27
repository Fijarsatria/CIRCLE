<div class="recipient-list">
  @foreach($circles->where('state','accepted') as $group)
    <label><input type="checkbox" name="circles[]" value="{{ $group->id }}"><i data-lucide="orbit"></i>{{ $group->name }}</label>
  @endforeach
  @foreach($trusted as $peer)
    <label><input type="checkbox" name="friends[]" value="{{ $peer->id }}"><i data-lucide="user-round"></i>{{ $peer->name }}</label>
  @endforeach
  @if(!$trusted->count() && !$circles->where('state','accepted')->count())<a href="/friends" class="text-link">Tambahkan teman atau bergabung dengan Circle dahulu</a>@endif
</div>

@foreach (['Circle'=>$circles->where('state','accepted'), 'Komunitas'=>$communities->whereNotNull('joined_at')] as $scope=>$rooms)
  @if($rooms->isNotEmpty())
    <h3 class="room-section">{{ $scope }}</h3>
    @foreach($rooms as $room)
      @php($private = $scope === 'Circle')
      <button class="person-row chat-person" type="button" data-chat-user="{{ $private ? 'c' : 'g' }}{{ $room->id }}" data-name="{{ $room->name }}"
        data-scope="{{ $private ? 'Circle privat · Khusus anggota' : 'Komunitas terbuka · '.$room->members.' anggota' }}">
        <span class="avatar room-orb">
          @if($private && $room->photo_path)<img src="/circles/{{ $room->id }}/photo" alt="">
          @else<i data-lucide="{{ $private ? 'orbit' : 'globe' }}"></i>@endif
        </span>
        <span><strong>{{ $room->name }}</strong><small class="last-message">{{ $private ? 'Chat Circle' : $room->members.' anggota' }}</small></span>
      </button>
    @endforeach
  @endif
@endforeach

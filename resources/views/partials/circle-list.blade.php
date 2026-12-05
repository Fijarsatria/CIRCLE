{{-- PIC Fijar (FR04): bagian ini juga dipakai saat daftar diperbarui lewat fetch. --}}
<div id="circle-list" class="circle-grid">
        @forelse($circles as $circle)
            <article class="circle-card">
                <div class="circle-art"><i
                        data-lucide="orbit"></i><span>{{ $circle->state === 'invited' ? 'UNDANGAN BARU' : 'CIRCLE-MU' }}</span>
                </div>
                <h2>{{ $circle->name }}</h2>
                <p class="muted">{{ $circle->description }}</p>
                <p class="privacy-line"><i data-lucide="shield-check"></i>Bergabung tidak membagikan
                    lokasi.</p>
                @if ($circle->state === 'invited')
                    <div class="button-row"><button class="btn-primary" data-action="respond-circle"
                            data-id="{{ $circle->id }}" data-accept="1">Terima undangan</button><button
                            class="btn-light" data-action="respond-circle" data-id="{{ $circle->id }}"
                            data-accept="0">Tolak</button></div>
                @elseif($circle->state === 'accepted')
                    <div class="button-row"><button class="btn-light" data-action="members"
                            data-id="{{ $circle->id }}" data-name="{{ $circle->name }}">Lihat
                            anggota</button>
                        @if ($circle->owner_id === auth()->id())
                            <button class="btn-primary" data-action="invite"
                            data-id="{{ $circle->id }}">Undang teman</button>@else<button
                                class="danger-link" data-action="leave"
                                data-id="{{ $circle->id }}">Keluar</button>
                        @endif
                    </div>
                @else<span
                        class="badge-soft">{{ $circle->state === 'left' ? 'Sudah keluar' : 'Undangan ditolak' }}</span>
                @endif
            </article>
        @empty<div class="empty-state"><i data-lucide="users-round"></i>
                <h2>Mulai dari lingkaran kecil.</h2>
                <p>Buat circle, lalu undang orang yang kamu percaya.</p><button class="btn-primary"
                    data-open="create-circle">Buat circle pertama</button>
            </div>
        @endforelse
    </div>
<template id="circle-choices">
    @foreach ($circles->where('state', 'accepted') as $circle)
        <option value="{{ $circle->id }}">{{ $circle->name }}</option>
    @endforeach
</template>

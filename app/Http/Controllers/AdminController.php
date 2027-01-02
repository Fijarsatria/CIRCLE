<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\Inbox;
use App\Services\MomentLifetime;
use App\Services\Venues;
use App\Services\Visibility;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

// PIC Azizah (FR16): moderasi, pembatasan akun, dan riwayat tindakan.
class AdminController extends Controller
{
    public function __construct(private Inbox $inbox) {}

    // GET /admin. Muat ringkasan, antrean laporan, akun, dan riwayat tindakan untuk admin.blade.php.
    public function index(Visibility $visibility)
    {
        // Dasbor tidak mengambil koordinat, pesan, atau seluruh momen privat.
        $users = User::orderBy('id')->get(['id', 'name', 'bio', 'role', 'status', 'created_at']);
        $reports = DB::table('reports as r')
            ->join('users as u', 'u.id', '=', 'r.reporter_id')
            ->leftJoin('users as target', 'target.id', '=', 'r.reported_user_id')
            ->leftJoin('moments as m', 'm.id', '=', 'r.moment_id')
            ->select('r.*', 'u.name as reporter', 'target.name as reported_name', 'target.status as reported_status', 'm.caption', 'm.status as moment_status')
            ->orderByDesc('r.id')->get();
        $stats = ['users' => $users->count(), 'circles' => DB::table('circles')->count(), 'moments' => DB::table('moments as m')->join('users as u', 'm.user_id', '=', 'u.id')->where('m.status', 'published')->where('u.status', 'active')->where('m.created_at', '>', MomentLifetime::cutoff())->count(), 'reports' => $reports->where('state', 'open')->count()];
        $logs = DB::table('audit_logs as a')->leftJoin('users as u', 'u.id', '=', 'a.actor_id')->orderByDesc('a.id')->limit(20)->get(['a.*', 'u.name']);
        $publicMoments = $visibility->moments(null)
            ->orderByDesc('m.id')
            ->paginate(20, ['m.id', 'm.caption', 'u.name as author'], 'moments_page')
            ->fragment('public-moments');

        $venues = DB::table('venues')->orderByRaw("case when status='pending' then 0 else 1 end")->latest('id')->get();
        $periodDays = request()->integer('days') === 28 ? 28 : 7;
        $start = today()->subDays($periodDays - 1);
        // Sertakan riwayat tanpa media agar grafik aktivitas tetap utuh setelah pembersihan.
        $published = DB::table('moments')->select('created_at')->where('created_at', '>=', $start)
            ->unionAll(DB::table('moment_history')->select('created_at')->where('created_at', '>=', $start));
        $totals = DB::query()->fromSub($published, 'uploads')
            ->selectRaw('DATE(created_at) as day, count(*) as total')->groupByRaw('DATE(created_at)')->pluck('total', 'day');
        $days = collect(range(0, $periodDays - 1))->mapWithKeys(function ($n) use ($start, $totals) {
            $day = $start->copy()->addDays($n);

            return [$day->format('d/m') => $totals->get($day->toDateString(), 0)];
        });
        $categories = Venues::published()->selectRaw('category,count(*) as total')
            ->groupBy('category')->orderByDesc('total')->pluck('total', 'category');
        $ratings = DB::table('venue_ratings')->count();

        return view('admin', compact('users', 'reports', 'stats', 'logs', 'publicMoments', 'venues', 'categories', 'days', 'ratings', 'periodDays'));
    }

    public function reviewVenue(Request $request, int $venue)
    {
        $data = $request->validate(['status' => ['required', Rule::in(['published', 'rejected', 'hidden'])], 'reason' => 'required|string|min:5|max:500']);
        DB::transaction(function () use ($venue, $data, $request) {
            $row = DB::table('venues')->where('id', $venue)->lockForUpdate()->first();
            abort_unless($row, 404);
            $allowed = ['pending' => ['published', 'rejected'], 'published' => ['hidden'], 'hidden' => ['published']];
            $status = $data['status'];
            abort_unless(in_array($status, $allowed[$row->status] ?? [], true), 409, 'Status tempat berubah. Muat ulang daftar.');
            DB::table('venues')->where('id', $venue)->update(['status' => $status, 'updated_at' => now()]);
            $this->audit($request, 'venue.'.$status, $venue, $data['reason']);
            if ($row->owner_id) {
                $label = ['published' => 'diterbitkan', 'hidden' => 'disembunyikan', 'rejected' => 'ditolak'][$status];
                $this->inbox->send($row->owner_id, 'account', 'Tempat '.$label, $row->name.' '.$label.' oleh admin.', $data['reason'],
                    $status === 'published' ? '/map?venue='.$venue : null);
            }
        }, 3);

        return redirect('/admin#venues')->with('notice', 'Keputusan tempat disimpan.');
    }

    // POST /admin/reports/{report}. Simpan keputusan, alasan, dan audit dalam satu transaksi.
    public function resolve(Request $request, int $report)
    {
        $data = $request->validate(['action' => ['required', Rule::in(['dismiss', 'hide', 'suspend'])], 'reason' => 'required|string|min:5|max:500']);
        DB::transaction(function () use ($report, $data, $request) {
            $row = DB::table('reports')->where('id', $report)->lockForUpdate()->first();
            abort_unless($row && $row->state === 'open', 409, 'Laporan sudah ditangani.');
            if ($data['action'] === 'hide') {
                $moment = DB::table('moments')->where('id', $row->moment_id)->lockForUpdate()->first();
                abort_unless($moment && $moment->status === 'published', 422, 'Momen sudah tidak tersedia. Tutup laporan dengan alasan yang sesuai.');
                $this->hide($moment->id, $moment->user_id, $data['reason']);
            } elseif ($data['action'] === 'suspend') {
                $target = User::whereKey($row->reported_user_id)->lockForUpdate()->first();
                abort_unless($target && $target->role === 'user' && $target->status === 'active', 422, 'Akun sudah tidak aktif. Tutup laporan dengan alasan yang sesuai.');
                $this->changeStatus($request, $target, 'suspended', $data['reason']);
            }
            DB::table('reports')->where('id', $report)->update(['state' => 'resolved', 'resolution' => $data['reason'], 'updated_at' => now()]);
            $this->audit($request, 'report.'.$data['action'], $report, $data['reason']);
            $outcome = match ($data['action']) {
                'hide' => 'Momen disembunyikan.',
                'suspend' => 'Akses akun yang dilaporkan dibatasi.',
                default => 'Laporan ditutup setelah ditinjau.',
            };
            $this->inbox->send($row->reporter_id, 'report', 'Laporan selesai ditinjau', "Laporan #{$report}. {$outcome}", $data['reason']);
        }, 3);

        return redirect('/admin#reports')->with('notice', 'Laporan diselesaikan dan tindakan dicatat.');
    }

    // PATCH /admin/users/{user}. Admin mengedit profil dasar pengguna dengan alasan tercatat.
    public function updateUser(Request $request, int $user)
    {
        $data = $request->validate([
            'name' => 'required|string|max:60',
            'bio' => 'nullable|string|max:160',
            'reason' => 'required|string|min:5|max:500',
        ]);

        DB::transaction(function () use ($request, $user, $data) {
            $target = User::whereKey($user)->lockForUpdate()->firstOrFail();
            abort_if($target->role === 'admin' || $target->status === 'deleted', 422);
            $target->update(['name' => $data['name'], 'bio' => $data['bio'] ?? '']);
            $this->audit($request, 'user.edit', $user, $data['reason']);
            $this->inbox->send($user, 'account', 'Profil diperbarui admin', 'Admin memperbarui informasi profilmu.', $data['reason'], '/profile');
        });

        return redirect('/admin#users')->with('notice', 'Profil pengguna diperbarui.');
    }

    // POST /admin/users/{user}. Status deleted menghapus akses tanpa memutus relasi di database.
    public function status(Request $request, int $user)
    {
        $data = $request->validate(['status' => ['required', Rule::in(['active', 'suspended', 'deleted'])], 'reason' => 'required|string|min:5|max:500']);
        DB::transaction(function () use ($user, $data, $request) {
            $target = User::whereKey($user)->lockForUpdate()->firstOrFail();
            abort_if($target->role === 'admin', 422, 'Akun admin tidak dapat diubah melalui tindakan ini.');
            $this->changeStatus($request, $target, $data['status'], $data['reason']);
        }, 3);

        return redirect('/admin#users')->with('notice', 'Status akun diperbarui.');
    }

    // POST /admin/moments/{moment}/hide. Aksi langsung hanya berlaku untuk momen publik.
    public function hideMoment(Request $request, int $moment, Visibility $visibility)
    {
        $data = $request->validate(['reason' => 'required|string|min:5|max:500']);
        DB::transaction(function () use ($request, $moment, $visibility, $data) {
            $record = $visibility->moments(null)->where('m.id', $moment)->lockForUpdate()->first(['m.id', 'm.user_id']);
            abort_unless($record, 404);
            $this->hide($moment, $record->user_id, $data['reason']);
            $this->audit($request, 'moment.hide', $moment, $data['reason']);
        }, 3);

        return redirect('/admin#public-moments')->with('notice', 'Momen disembunyikan dari feed dan peta.');
    }

    private function hide(int $moment, int $owner, string $reason): void
    {
        DB::table('moments')->where('id', $moment)->update(['status' => 'hidden', 'updated_at' => now()]);
        $this->inbox->send($owner, 'moderation', 'Momen disembunyikan', "Momen #{$moment} dihapus dari tampilan feed dan peta.", $reason);
    }

    private function changeStatus(Request $request, User $target, string $status, string $reason): void
    {
        if ($target->status === $status) {
            return;
        }

        $target->status = $status;
        $target->save();
        if ($status !== 'active') {
            DB::table('friend_shares')->where('user_id', $target->id)->orWhere('friend_id', $target->id)->delete();
            DB::table('location_shares')->where('user_id', $target->id)->delete();
            if (config('session.driver') === 'database') {
                DB::connection(config('session.connection'))->table(config('session.table'))->where('user_id', $target->id)->delete();
            }
        }

        [$title, $message] = match ($status) {
            'suspended' => ['Akun dibatasi', 'Chat, momen, dan berbagi lokasi dinonaktifkan untuk akunmu.'],
            'deleted' => ['Akses akun dihapus', 'Admin mencabut akses akunmu ke fitur CIRCLE.'],
            default => ['Akun aktif kembali', 'Kamu bisa menggunakan fitur CIRCLE lagi.'],
        };
        $this->audit($request, 'user.'.$status, $target->id, $reason);
        $this->inbox->send($target->id, 'account', $title, $message, $reason);
    }

    // Simpan pelaku, sasaran, dan alasan dari tindakan pengelolaan.
    private function audit(Request $request, string $action, int $target, string $reason): void
    {
        DB::table('audit_logs')->insert([
            'actor_id' => $request->user()->id,
            'action' => $action,
            'target_id' => $target,
            'reason' => $reason,
            'created_at' => now(),
        ]);
    }
}

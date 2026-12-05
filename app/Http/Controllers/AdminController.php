<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\Visibility;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

// PIC Azizah (FR16): moderasi, pembatasan akun, dan riwayat tindakan.
class AdminController extends Controller
{
    // GET /admin. Muat ringkasan, antrean laporan, akun, dan riwayat tindakan untuk admin.blade.php.
    public function index(Visibility $visibility)
    {
        // Dasbor tidak mengambil koordinat, pesan, atau seluruh momen privat.
        $users = User::orderBy('id')->get(['id', 'name', 'role', 'status', 'created_at']);
        $reports = DB::table('reports as r')->join('users as u', 'u.id', '=', 'r.reporter_id')->leftJoin('moments as m', 'm.id', '=', 'r.moment_id')->select('r.*', 'u.name as reporter', 'm.caption')->orderByDesc('r.id')->get();
        $stats = ['users' => $users->count(), 'circles' => DB::table('circles')->count(), 'moments' => DB::table('moments')->where('status', 'published')->count(), 'reports' => $reports->where('state', 'open')->count()];
        $logs = DB::table('audit_logs as a')->leftJoin('users as u', 'u.id', '=', 'a.actor_id')->orderByDesc('a.id')->limit(20)->get(['a.*', 'u.name']);
        $publicMoments = $visibility->moments(null)
            ->orderByDesc('m.id')
            ->paginate(20, ['m.id', 'm.caption', 'u.name as author'], 'moments_page')
            ->fragment('public-moments');

        return view('admin', compact('users', 'reports', 'stats', 'logs', 'publicMoments'));
    }

    // POST /admin/reports/{report}. Simpan keputusan, alasan, dan audit dalam satu transaksi.
    public function resolve(Request $request, int $report)
    {
        $data = $request->validate(['action' => ['required', Rule::in(['dismiss', 'hide'])], 'reason' => 'required|string|min:5|max:500']);
        DB::transaction(function () use ($report, $data, $request) {
            $row = DB::table('reports')->where('id', $report)->lockForUpdate()->first();
            abort_unless($row && $row->state === 'open', 409, 'Laporan sudah ditangani.');
            if ($data['action'] === 'hide') {
                DB::table('moments')->where('id', $row->moment_id)->update(['status' => 'hidden', 'updated_at' => now()]);
            }
            DB::table('reports')->where('id', $report)->update(['state' => 'resolved', 'resolution' => $data['reason'], 'updated_at' => now()]);
            DB::table('audit_logs')->insert(['actor_id' => $request->user()->id, 'action' => 'report.'.$data['action'], 'target_id' => $report, 'reason' => $data['reason'], 'created_at' => now()]);
        });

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
            $target->status = $data['status'];
            $target->save();
            if ($data['status'] !== 'active') {
                DB::table('location_shares')->where('user_id', $target->id)->delete();
                DB::table('sessions')->where('user_id', $target->id)->delete();
            }
            $this->audit($request, 'user.'.$data['status'], $user, $data['reason']);
        });

        return redirect('/admin#users')->with('notice','Status akun diperbarui.');
    }

    // POST /admin/moments/{moment}/hide. Aksi langsung hanya berlaku untuk momen publik.
    public function hideMoment(Request $request, int $moment, Visibility $visibility)
    {
        $data = $request->validate(['reason' => 'required|string|min:5|max:500']);
        DB::transaction(function () use ($request, $moment, $visibility, $data) {
            $record = $visibility->moments(null)->where('m.id', $moment)->lockForUpdate()->first(['m.id']);
            abort_unless($record, 404);
            DB::table('moments')->where('id', $moment)->update(['status' => 'hidden', 'updated_at' => now()]);
            $this->audit($request, 'moment.hide', $moment, $data['reason']);
        });

        return redirect('/admin#public-moments')->with('notice', 'Momen disembunyikan dari feed dan peta.');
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

<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

// PIC Azizah (FR16): moderasi, pembatasan akun, dan riwayat tindakan.
class AdminController extends Controller
{
    // GET /admin. Muat ringkasan, antrean laporan, akun, dan riwayat tindakan untuk admin.blade.php.
    public function index()
    {
        // Dasbor tidak mengambil koordinat, pesan, atau seluruh momen privat.
        $users = User::orderBy('id')->get(['id', 'name', 'role', 'status', 'created_at']);
        $reports = DB::table('reports as r')->join('users as u', 'u.id', '=', 'r.reporter_id')->leftJoin('moments as m', 'm.id', '=', 'r.moment_id')->select('r.*', 'u.name as reporter', 'm.caption')->orderByDesc('r.id')->get();
        $stats = ['users' => $users->count(), 'circles' => DB::table('circles')->count(), 'moments' => DB::table('moments')->where('status', 'published')->count(), 'reports' => $reports->where('state', 'open')->count()];
        $logs = DB::table('audit_logs as a')->leftJoin('users as u', 'u.id', '=', 'a.actor_id')->orderByDesc('a.id')->limit(20)->get(['a.*', 'u.name']);

        return view('admin', compact('users', 'reports', 'stats', 'logs'));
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

    // POST /admin/users/{user}. Ubah status akun. Saat akun dibatasi, hapus sesi dan posisi yang dibagikan.
    public function status(Request $request, int $user)
    {
        $data = $request->validate(['status' => ['required', Rule::in(['active', 'suspended'])], 'reason' => 'required|string|min:5|max:500']);
        $target = User::findOrFail($user);
        abort_if($target->role === 'admin', 422, 'Akun admin tidak dapat diubah melalui tindakan ini.');
        DB::transaction(function () use ($target, $data, $request) {
            $target->status = $data['status'];
            $target->save();
            if ($data['status'] === 'suspended') {
                DB::table('location_shares')->where('user_id', $target->id)->delete();
                DB::table('sessions')->where('user_id', $target->id)->delete();
            }
            DB::table('audit_logs')->insert(['actor_id' => $request->user()->id, 'action' => 'user.'.$data['status'], 'target_id' => $target->id, 'reason' => $data['reason'], 'created_at' => now()]);
        });

        return redirect('/admin#users')->with('notice','Status akun diperbarui.');
    }
}

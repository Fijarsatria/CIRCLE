<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\Inbox;
use App\Services\Visibility;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ReportController extends Controller
{
    public function store(Request $request, Visibility $visibility, Inbox $inbox)
    {
        $data = $request->validate([
            'moment_id' => 'nullable|required_without:reported_user_id|prohibits:reported_user_id|integer|min:1',
            'reported_user_id' => 'nullable|required_without:moment_id|prohibits:moment_id|integer|min:1',
            'reason' => 'required|string|min:5|max:200',
        ]);
        $reporter = $request->user();
        $isMoment = isset($data['moment_id']);

        if ($isMoment) {
            abort_unless($visibility->moments($reporter)->where('m.id', $data['moment_id'])->where('m.user_id', '!=', $reporter->id)->exists(), 404);
        } else {
            $target = (int) $data['reported_user_id'];
            abort_if($target === $reporter->id, 422, 'Kamu tidak bisa melaporkan akun sendiri.');
            abort_unless(User::whereKey($target)->where(['role' => 'user', 'status' => 'active'])->exists(), 404);
            abort_if(DB::table('blocks')->where(['user_id' => $target, 'blocked_id' => $reporter->id])->exists(), 404);
        }

        $created = DB::transaction(function () use ($data, $reporter, $isMoment, $inbox) {
            User::whereKey($reporter->id)->lockForUpdate()->firstOrFail();
            $subject = $isMoment ? 'moment_id' : 'reported_user_id';
            if (DB::table('reports')->where(['reporter_id' => $reporter->id, $subject => $data[$subject], 'state' => 'open'])->exists()) {
                return false;
            }

            $id = DB::table('reports')->insertGetId([
                ...$data,
                'reporter_id' => $reporter->id,
                'state' => 'open',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            $subjectLabel = $isMoment ? 'momen' : 'akun';
            $inbox->send($reporter->id, 'report', 'Laporan diterima', "Laporan #{$id} tentang {$subjectLabel} menunggu tinjauan admin.", $data['reason']);
            foreach (User::where(['role' => 'admin', 'status' => 'active'])->pluck('id') as $admin) {
                $inbox->send($admin, 'report', 'Laporan baru', "Laporan {$subjectLabel} #{$id} siap ditinjau.", url: '/admin?report='.$id.'#report-'.$id);
            }

            return true;
        }, 3);

        return response()->json(['message' => $created ? 'Laporan diterima. Ikuti perkembangannya di Notifikasi.' : 'Laporan yang sama masih dalam tinjauan.']);
    }
}

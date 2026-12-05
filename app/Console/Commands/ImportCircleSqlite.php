<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use RuntimeException;

// PIC Fijar (integrasi): salin data aplikasi lama ke instalasi MySQL lokal yang kosong.
class ImportCircleSqlite extends Command
{
    protected $signature = 'circle:import-sqlite';

    protected $description = 'Salin akun dan data CIRCLE dari database/database.sqlite ke MySQL lokal';

    // php artisan circle:import-sqlite. Salin data lama setelah php artisan migrate di MySQL.
    public function handle(): int
    {
        $target = DB::connection();
        if (! app()->environment('local') || ! in_array($target->getDriverName(), ['mysql', 'mariadb'], true)) {
            $this->error('Impor ini hanya tersedia untuk MySQL atau MariaDB di lingkungan lokal.');

            return self::FAILURE;
        }

        $path = database_path('database.sqlite');
        if (! is_file($path)) {
            $this->error('File sumber database/database.sqlite tidak ditemukan.');

            return self::FAILURE;
        }

        config(['database.connections.circle_legacy' => [
            'driver' => 'sqlite',
            'database' => $path,
            'prefix' => '',
            'foreign_key_constraints' => true,
        ]]);
        $source = DB::connection('circle_legacy');
        // Urutkan tabel induk terlebih dahulu agar foreign key tetap diverifikasi.
        $tables = ['users', 'circles', 'circle_members', 'friendships', 'blocks',
            'moments', 'messages', 'places', 'reports', 'audit_logs'];

        try {
            $counts = $source->transaction(fn () => $target->transaction(function () use ($source, $target, $tables) {
                foreach ($tables as $table) {
                    if (! $source->getSchemaBuilder()->hasTable($table) || ! $target->getSchemaBuilder()->hasTable($table)) {
                        throw new RuntimeException("Tabel {$table} belum tersedia. Jalankan migrasi MySQL dahulu.");
                    }
                    if ($target->table($table)->exists()) {
                        throw new RuntimeException("Tabel {$table} di MySQL sudah berisi data. Impor memerlukan database tujuan kosong.");
                    }
                }

                $counts = [];
                foreach ($tables as $table) {
                    $source->table($table)->chunkById(200, function (Collection $rows) use ($target, $table) {
                        $target->table($table)->insert($rows->map(fn ($row) => (array) $row)->all());
                    });
                    $counts[$table] = $target->table($table)->count();
                }

                return $counts;
            }));
        } catch (\Throwable $exception) {
            $this->error($exception instanceof RuntimeException && ! $exception instanceof \PDOException
                ? $exception->getMessage()
                : 'Impor gagal. Periksa koneksi MySQL dan jalankan php artisan migrate.');

            return self::FAILURE;
        }

        // Sesi, antrean, cache dan posisi live memulai ulang pada backend baru.
        $this->table(['Tabel', 'Jumlah'], collect($counts)->map(fn ($count, $table) => [$table, $count])->values()->all());
        $this->info('Impor selesai. Foto masih menggunakan file privat yang sama di folder storage.');

        return self::SUCCESS;
    }
}

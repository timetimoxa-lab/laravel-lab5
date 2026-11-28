<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // На случай, если в старой БД флаг is_admin уже стоял у других пользователей:
        // оставляем права администратора строго за фиксированным аккаунтом @admin.
        DB::table('users')
            ->where('is_admin', true)
            ->where(function ($q) {
                $q->whereNull('username')->orWhere('username', '!=', 'admin');
            })
            ->update(['is_admin' => false]);

        $driver = DB::getDriverName();

        // Частичный уникальный индекс: на уровне самой БД не может быть больше одной строки с is_admin = 1
        if (in_array($driver, ['sqlite', 'pgsql'], true)) {
            DB::statement('CREATE UNIQUE INDEX IF NOT EXISTS users_single_admin_unique ON users (is_admin) WHERE is_admin = 1');
        }
    }

    public function down(): void
    {
        $driver = DB::getDriverName();

        if (in_array($driver, ['sqlite', 'pgsql'], true)) {
            DB::statement('DROP INDEX IF EXISTS users_single_admin_unique');
        }
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * The app used to run in UTC, so every saved date-time is 6:30 behind Yangon.
 * Now that the app runs in Asia/Yangon, move the saved values forward once so old
 * invoices keep showing the right time. Date-only columns (received_date) are untouched.
 */
return new class extends Migration
{
    private const MINUTES = 390; // UTC+6:30

    private const SKIP = ['migrations', 'sessions', 'cache', 'cache_locks', 'jobs', 'job_batches', 'failed_jobs', 'password_reset_tokens'];

    public function up(): void
    {
        if (config('app.timezone') !== 'Asia/Yangon') {
            return;
        }

        $this->shift(self::MINUTES);
    }

    public function down(): void
    {
        if (config('app.timezone') !== 'Asia/Yangon') {
            return;
        }

        $this->shift(-self::MINUTES);
    }

    private function shift(int $minutes): void
    {
        $driver = DB::getDriverName();

        foreach (Schema::getTables() as $table) {
            $name = $table['name'];
            if (in_array($name, self::SKIP, true)) {
                continue;
            }

            $columns = collect(Schema::getColumns($name))
                ->filter(fn ($c) => in_array(strtolower($c['type_name']), ['timestamp', 'datetime'], true))
                ->pluck('name');

            if ($columns->isEmpty()) {
                continue;
            }

            $set = $columns->map(fn ($c) => match ($driver) {
                'sqlite' => "\"$c\" = datetime(\"$c\", '" . ($minutes >= 0 ? '+' : '') . "$minutes minutes')",
                default => "`$c` = DATE_ADD(`$c`, INTERVAL $minutes MINUTE)",
            })->implode(', ');

            $quoted = $driver === 'sqlite' ? "\"$name\"" : "`$name`";
            DB::statement("UPDATE $quoted SET $set");
        }
    }
};

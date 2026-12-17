<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('units')->whereIn('name', ['ထည်', 'အထည်'])->update(['name' => 'Pcs']);
    }

    public function down(): void
    {
        // Existing piece units cannot be distinguished from renamed units.
    }
};

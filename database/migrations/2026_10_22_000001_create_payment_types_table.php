<?php

use App\Models\PaymentType;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payment_types', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->timestamps();

            $table->unique(['tenant_id', 'name']);
        });

        Schema::table('invoices', function (Blueprint $table) {
            $table->foreignId('payment_type_id')->nullable()->after('transition_id')->constrained()->nullOnDelete();
        });

        // Give every existing shop the default payment types.
        foreach (DB::table('tenants')->pluck('id') as $tenantId) {
            foreach (PaymentType::DEFAULTS as $name) {
                DB::table('payment_types')->insert([
                    'tenant_id' => $tenantId,
                    'name' => $name,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }
    }

    public function down(): void
    {
        Schema::table('invoices', function (Blueprint $table) {
            $table->dropConstrainedForeignId('payment_type_id');
        });

        Schema::dropIfExists('payment_types');
    }
};

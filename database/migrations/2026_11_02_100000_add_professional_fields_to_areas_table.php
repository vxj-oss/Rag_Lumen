<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('areas', function (Blueprint $table) {
            $table->string('codigo', 30)->nullable()->unique()->after('id');
            $table->foreignId('responsable_id')->nullable()->after('nombre')->constrained('empleados')->nullOnDelete();
            $table->decimal('presupuesto', 12, 2)->nullable()->after('descripcion');
            $table->string('color', 7)->nullable()->default('#10b981')->after('presupuesto');
        });
    }

    public function down(): void
    {
        Schema::table('areas', function (Blueprint $table) {
            $table->dropConstrainedForeignId('responsable_id');
            $table->dropColumn(['codigo', 'presupuesto', 'color']);
        });
    }
};

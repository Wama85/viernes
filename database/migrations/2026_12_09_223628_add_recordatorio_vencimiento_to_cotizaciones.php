<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('cotizaciones', function (Blueprint $table) {
            // Fecha de vencimiento sobre la que ya se avisó al cliente. Si la vigencia cambia, se vuelve a avisar.
            $table->dateTime('recordatorio_vencimiento')->nullable()->after('fecha_vencimiento');
        });
    }

    public function down(): void
    {
        Schema::table('cotizaciones', function (Blueprint $table) {
            $table->dropColumn('recordatorio_vencimiento');
        });
    }
};

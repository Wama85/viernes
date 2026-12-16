<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Se agrega la columna permitiendo vacío, para no fallar con las filas existentes.
        Schema::table('cotizaciones', function (Blueprint $table) {
            $table->char('ulid', 26)->nullable()->unique()->after('id_cotizacion');
        });

        // 2. Se les asigna un código a las cotizaciones que ya existen.
        DB::table('cotizaciones')->whereNull('ulid')->orderBy('id_cotizacion')->each(function ($fila) {
            DB::table('cotizaciones')
                ->where('id_cotizacion', $fila->id_cotizacion)
                ->update(['ulid' => strtolower((string) Str::ulid())]);
        });

        // 3. Ya con todas llenas, la columna pasa a ser obligatoria.
        Schema::table('cotizaciones', function (Blueprint $table) {
            $table->char('ulid', 26)->nullable(false)->change();
        });
    }

    public function down(): void
    {
        Schema::table('cotizaciones', function (Blueprint $table) {
            $table->dropUnique(['ulid']);
            $table->dropColumn('ulid');
        });
    }
};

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
        // 1) Columna nueva. Empieza permitiendo vacío (nullable) porque los registros
        //    que ya existen todavía no tienen código.
        Schema::table('usuarios', function (Blueprint $tabla) {
            $tabla->char('ulid', 26)->nullable()->unique()->after('id_usuario');
        });

        // 2) Rellenar: a cada usuario existente se le asigna su propio código.
        $ids = DB::table('usuarios')->whereNull('ulid')->pluck('id_usuario');

        foreach ($ids as $id) {
            DB::table('usuarios')
                ->where('id_usuario', $id)
                ->update(['ulid' => strtolower((string) Str::ulid())]);
        }

        // 3) Ya todos tienen código: se vuelve obligatorio (no puede quedar vacío).
        Schema::table('usuarios', function (Blueprint $tabla) {
            $tabla->char('ulid', 26)->nullable(false)->change();
        });
    }

    public function down(): void
    {
        Schema::table('usuarios', function (Blueprint $tabla) {
            $tabla->dropUnique(['ulid']);
            $tabla->dropColumn('ulid');
        });
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Reparto personalizado: mapa [user_id => monto] con la parte de cada participante
        // (el creador incluido). Cuando es null el reparto es en partes iguales.
        Schema::table('incomes', function (Blueprint $table) {
            $table->json('split_amounts')->nullable()->after('split_with');
        });

        Schema::table('outcomes', function (Blueprint $table) {
            $table->json('split_amounts')->nullable()->after('split_with');
        });
    }

    public function down(): void
    {
        Schema::table('incomes', function (Blueprint $table) {
            $table->dropColumn('split_amounts');
        });

        Schema::table('outcomes', function (Blueprint $table) {
            $table->dropColumn('split_amounts');
        });
    }
};

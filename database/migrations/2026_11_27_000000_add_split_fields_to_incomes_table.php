<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('incomes', function (Blueprint $table) {
            // Un ingreso compartido guarda solo la parte del creador y los ids de las personas
            // con las que se reparte (mismo esquema que los gastos compartidos).
            $table->boolean('split_enabled')->default(false)->after('amount');
            $table->json('split_with')->nullable()->after('split_enabled');

            // Enlaza los ingresos generados automaticamente con el ingreso compartido que los origino.
            // Permite devolver el saldo de cada usuario vinculado de forma exacta al editar o eliminar.
            $table->foreignId('parent_income_id')
                ->nullable()
                ->after('user_id')
                ->constrained('incomes')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('incomes', function (Blueprint $table) {
            $table->dropConstrainedForeignId('parent_income_id');
            $table->dropColumn(['split_enabled', 'split_with']);
        });
    }
};

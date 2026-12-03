<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('quiniela_events', function (Blueprint $table) {
            // Porcentaje de lo recaudado que se queda quien organiza.
            $table->decimal('commission_percentage', 5, 2)->default(0)->after('price');
        });
    }

    public function down(): void
    {
        Schema::table('quiniela_events', function (Blueprint $table) {
            $table->dropColumn('commission_percentage');
        });
    }
};

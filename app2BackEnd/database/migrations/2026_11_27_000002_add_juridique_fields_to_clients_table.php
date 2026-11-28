<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('clients', function (Blueprint $table) {
            $table->string('sous_statut', 50)->nullable()->after('statut');
            $table->string('numero_decision', 100)->nullable()->after('sous_statut');
            $table->string('type_client', 20)->nullable()->after('numero_decision'); // 'Nouveau' | 'Ancien'
        });
    }

    public function down(): void
    {
        Schema::table('clients', function (Blueprint $table) {
            $table->dropColumn(['sous_statut', 'numero_decision', 'type_client']);
        });
    }
};

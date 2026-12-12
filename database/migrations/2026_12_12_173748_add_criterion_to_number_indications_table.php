<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('number_indications', function (Blueprint $table) {
            $table->string('criterion', 40)->default('all_history')->after('based_on_contest_number')
                ->comment('Critério de pontuação usado no registro');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('number_indications', function (Blueprint $table) {
            $table->dropColumn('criterion');
        });
    }
};

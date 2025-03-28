<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up()
    {
        Schema::table('user_group', function (Blueprint $table) {
            // Voeg de user_id kolom toe
            $table->unsignedBigInteger('user_id')->nullable();

            // Voeg de foreign key constraint toe
            $table->foreign('user_id')->references('id')->on('users')
                  ->onDelete('cascade') // Optioneel: als de user wordt verwijderd, worden de rijen in user_group ook verwijderd
                  ->onUpdate('cascade'); // Optioneel: als de id van de gebruiker wordt bijgewerkt, wordt deze wijziging doorgevoerd
        });
    }
    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('user_group', function (Blueprint $table) {
            //
        });
    }
};

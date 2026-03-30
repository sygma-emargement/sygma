<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // 1. Ajouter les colonnes géographiques
        Schema::table('sessions_emargement', function (Blueprint $table) {
            $table->geography('coordonnees', subtype: 'point', srid: 4326)->nullable()->after('longitude');
        });

        Schema::table('presences', function (Blueprint $table) {
            $table->geography('coordonnees', subtype: 'point', srid: 4326)->nullable()->after('longitude');
        });

        // 2. Migrer les données existantes
        DB::statement('UPDATE sessions_emargement SET coordonnees = ST_SetSRID(ST_Point(longitude, latitude), 4326)::geography WHERE latitude IS NOT NULL AND longitude IS NOT NULL');
        DB::statement('UPDATE presences SET coordonnees = ST_SetSRID(ST_Point(longitude, latitude), 4326)::geography WHERE latitude IS NOT NULL AND longitude IS NOT NULL');

        // 3. Supprimer les anciennes colonnes
        Schema::table('sessions_emargement', function (Blueprint $table) {
            $table->dropColumn(['latitude', 'longitude']);
        });

        Schema::table('presences', function (Blueprint $table) {
            $table->dropColumn(['latitude', 'longitude']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // 1. Recréer les colonnes decimal
        Schema::table('sessions_emargement', function (Blueprint $table) {
            $table->decimal('latitude', 10, 8)->nullable();
            $table->decimal('longitude', 11, 8)->nullable();
        });

        Schema::table('presences', function (Blueprint $table) {
            $table->decimal('latitude', 10, 8)->nullable();
            $table->decimal('longitude', 11, 8)->nullable();
        });

        // 2. Rapatrier les données
        DB::statement('UPDATE sessions_emargement SET latitude = ST_Y(coordonnees::geometry), longitude = ST_X(coordonnees::geometry) WHERE coordonnees IS NOT NULL');
        DB::statement('UPDATE presences SET latitude = ST_Y(coordonnees::geometry), longitude = ST_X(coordonnees::geometry) WHERE coordonnees IS NOT NULL');

        // 3. Supprimer les colonnes géographiques
        Schema::table('sessions_emargement', function (Blueprint $table) {
            $table->dropColumn('coordonnees');
        });

        Schema::table('presences', function (Blueprint $table) {
            $table->dropColumn('coordonnees');
        });
    }
};

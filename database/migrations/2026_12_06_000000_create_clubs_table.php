<?php

/**
 * Legt die Stammdaten des Vereins an, mit genau einem Datensatz (ADR-0008).
 *
 * Den Datensatz legt die Migration selbst an, damit jede Stelle, die den Verein ausgibt, sich auf
 * ihn verlassen kann, auch eine bestehende Instanz direkt nach dem Deploy. Bis ein Admin ihn
 * umbenennt, heißt der Verein wie die Instanz in `APP_NAME`.
 *
 * Eingefügt wird ohne das Model, weil es mit jedem Fachmodul wächst und die Migration auch dann
 * noch laufen muss.
 */

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    public function up(): void
    {
        Schema::create('clubs', static function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            // Die Anschrift fehlt, bis ein Admin sie einträgt, und darf auch ganz leer bleiben.
            $table->string('street')->nullable();
            $table->string('postal_code')->nullable();
            $table->string('city')->nullable();
            $table->timestamps();
        });

        DB::table('clubs')->insert([
            'name' => Config::string('app.name'),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('clubs');
    }
};

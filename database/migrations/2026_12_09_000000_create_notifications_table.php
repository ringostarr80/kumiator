<?php

/**
 * Legt das Postfach in der App an (ADR-0009).
 *
 * `type` hält den Wert aus `App\Enums\NotificationType`, nicht den Klassennamen der Benachrichtigung: Eine
 * umbenannte Klasse ließe sonst die gespeicherten Zeilen unlesbar zurück. `data` hält nur die Parameter für
 * Text und Ziel, der Text entsteht erst beim Lesen.
 */

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    public function up(): void
    {
        Schema::create('notifications', static function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->string('type');
            $table->morphs('notifiable');
            $table->text('data');
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notifications');
    }
};

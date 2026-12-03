<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create($this->table(), function (Blueprint $table) {
            $table->id();
            $table->string('consent_id', 64)->index();
            $table->string('user_id')->nullable()->index();
            $table->string('version', 64);
            $table->json('allowed');
            $table->json('denied');
            $table->string('ip_address', 45)->nullable();
            $table->timestamp('created_at')->nullable()->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists($this->table());
    }

    private function table(): string
    {
        $table = config('consent.log.table');

        return is_string($table) && $table !== '' ? $table : 'consent_records';
    }
};

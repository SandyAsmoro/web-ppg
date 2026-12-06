<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Jejak audit E-Raport (append-only).
 *
 * Kunci asing sengaja nullOnDelete, bukan cascade: riwayat koreksi tidak boleh
 * hilang ketika entry raport atau pengguna dihapus. Identitas raport/pelaku
 * tetap dapat dilacak lewat snapshot di kolom metadata.
 * created_at diisi oleh database (waktu server database).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('raport_audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('raport_entry_id')->nullable()->constrained('raport_entries')->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('action', 40);
            $table->text('reason')->nullable();
            $table->string('old_status', 20)->nullable();
            $table->string('new_status', 20)->nullable();
            $table->json('metadata')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['raport_entry_id', 'id']);
            $table->index('action');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('raport_audit_logs');
    }
};

<?php

use App\Enums\MemoStatus;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use PhpParser\Node\NullableType;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('memos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('memo_number', 100)->nullable()->unique();
            $table->string('subject', 255)->nullable();
            $table->string('sender', 150)->nullable();
            $table->string('recipient', 150)->nullable();
            $table->date('memo_date')->nullable();
            $table->text('notes')->nullable();

            $table->string('original_filename', 255)->nullable();
            $table->string('file_path', 500)->nullable();
            $table->unsignedBigInteger('file_size')->nullable();
            $table->string('file_hash', 64)->nullable();

            $table->string('status', 30)->default(MemoStatus::UPLOADED->value)->index();
            $table->text('error_message')->nullable();

            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable()->index();
            $table->timestamps();

            $table->index(['status', 'memo_date'], 'idx_memos_status_date');
            $table->index('sender', 'idx_memos_sender');
            $table->index('recipient', 'idx_memos_recipient');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('memos');
    }
};

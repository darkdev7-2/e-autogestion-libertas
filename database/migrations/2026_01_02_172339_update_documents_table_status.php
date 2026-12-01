<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('documents', function (Blueprint $table) {
            $table->enum('status', ['valid', 'expired', 'archived'])->default('valid');
            // Adding title field as seen in previous logic (e.g. CheckDeadlines uses title or type?)
            // Migration create_documents had 'type'. CheckDeadlines uses 'title'?
            // create_documents migration shows only 'type' and 'file_path'.
            // CheckDocumentDeadlines uses $document->title.
            // If title missing, add it.
            if (!Schema::hasColumn('documents', 'title')) {
                $table->string('title')->nullable();
            }
        });
    }

    public function down(): void
    {
        Schema::table('documents', function (Blueprint $table) {
            $table->dropColumn('status');
            if (Schema::hasColumn('documents', 'title')) {
                $table->dropColumn('title');
            }
        });
    }
};

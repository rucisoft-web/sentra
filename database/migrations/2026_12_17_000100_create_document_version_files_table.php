<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Lampiran tambahan per versi dokumen (mis. dokumen legalitas yang terdiri dari beberapa file:
 * akta + SK Kemenkumham + NIB). File utama tetap di document_versions; lampiran ikut terkunci bersama versinya.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('document_version_files', function (Blueprint $table) {
            $table->id();
            $table->foreignId('document_version_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('sort')->default(1);
            $table->string('object_key')->nullable();
            $table->string('original_name');
            $table->string('mime')->nullable();
            $table->unsignedBigInteger('size')->default(0);
            $table->string('checksum', 64)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('document_version_files');
    }
};

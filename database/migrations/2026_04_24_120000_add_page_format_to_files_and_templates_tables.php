<?php

use App\Models\File;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('files', function (Blueprint $table) {
            $table->string('page_format')
                ->default(File::DEFAULT_PAGE_FORMAT)
                ->after('size');
        });

        Schema::table('templates', function (Blueprint $table) {
            $table->string('page_format')
                ->default(File::DEFAULT_PAGE_FORMAT)
                ->after('type');
        });
    }

    public function down(): void
    {
        Schema::table('templates', function (Blueprint $table) {
            $table->dropColumn('page_format');
        });

        Schema::table('files', function (Blueprint $table) {
            $table->dropColumn('page_format');
        });
    }
};

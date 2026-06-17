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
            $table->text('page_background')
                ->nullable()
                ->after('page_format');
        });

        Schema::table('templates', function (Blueprint $table) {
            $table->text('page_background')
                ->nullable()
                ->after('page_format');
        });
    }

    public function down(): void
    {
        Schema::table('templates', function (Blueprint $table) {
            $table->dropColumn('page_background');
        });

        Schema::table('files', function (Blueprint $table) {
            $table->dropColumn('page_background');
        });
    }
};

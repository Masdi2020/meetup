<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('booking_attachments', function (Blueprint $table) {
            $table->string('filename')->nullable()->change();
            $table->string('path')->nullable()->change();
            $table->string('mime_type')->nullable()->change();
            $table->unsignedBigInteger('size')->nullable()->change();
            $table->text('url')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $connection = Schema::getConnection();

        if ($connection->table('booking_attachments')->whereNotNull('url')->exists()) {
            throw new RuntimeException('Cannot remove booking result links while external links are stored.');
        }

        Schema::table('booking_attachments', function (Blueprint $table) {
            $table->dropColumn('url');
            $table->string('filename')->nullable(false)->change();
            $table->string('path')->nullable(false)->change();
            $table->string('mime_type')->nullable(false)->change();
            $table->unsignedBigInteger('size')->nullable(false)->change();
        });
    }
};

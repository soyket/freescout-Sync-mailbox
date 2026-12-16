<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateQuickMailboxSyncRequestsTable extends Migration
{
    public function up()
    {
        Schema::create('quickmailboxsync_requests', function (Blueprint $table) {
            $table->unsignedInteger('mailbox_id')->primary();
            $table->string('status', 16);
            $table->dateTime('requested_at');
            $table->dateTime('finished_at')->nullable();
            $table->index(['status', 'requested_at']);
        });
    }

    public function down()
    {
        Schema::dropIfExists('quickmailboxsync_requests');
    }
}

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddRemotePunchAndSourceTracking extends Migration
{
    public function up()
    {
        Schema::table('employees', function (Blueprint $table) {
            $table->boolean('allow_remote_punch')->default(false)->after('pin_code');
        });

        Schema::table('attendances', function (Blueprint $table) {
            $table->string('source', 20)->default('manual')->after('type');
            $table->string('punch_ip', 45)->nullable()->after('source');
        });

        Schema::table('leaves', function (Blueprint $table) {
            $table->string('source', 20)->default('manual')->after('type');
            $table->string('punch_ip', 45)->nullable()->after('source');
        });
    }

    public function down()
    {
        Schema::table('employees', function (Blueprint $table) {
            $table->dropColumn('allow_remote_punch');
        });

        Schema::table('attendances', function (Blueprint $table) {
            $table->dropColumn(['source', 'punch_ip']);
        });

        Schema::table('leaves', function (Blueprint $table) {
            $table->dropColumn(['source', 'punch_ip']);
        });
    }
}

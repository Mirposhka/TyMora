<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddGraceMinutesAndEmployeeRequests extends Migration
{
    public function up()
    {
        Schema::table('schedules', function (Blueprint $table) {
            $table->unsignedSmallInteger('grace_minutes')->default(0)->after('time_out');
        });

        Schema::create('employee_requests', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('emp_id');
            $table->string('kind', 20); // time_off | correction
            $table->string('category', 30)->nullable(); // vacation | sick | personal | time_in | time_out | both
            $table->date('start_date');
            $table->date('end_date')->nullable();
            $table->time('requested_time_in')->nullable();
            $table->time('requested_time_out')->nullable();
            $table->text('reason');
            $table->string('status', 20)->default('pending'); // pending | approved | rejected
            $table->unsignedInteger('reviewed_by')->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->string('admin_note', 255)->nullable();
            $table->timestamps();

            $table->foreign('emp_id')->references('id')->on('employees')->onDelete('cascade');
            $table->foreign('reviewed_by')->references('id')->on('users')->onDelete('set null');
            $table->index(['status', 'kind']);
        });
    }

    public function down()
    {
        Schema::dropIfExists('employee_requests');

        Schema::table('schedules', function (Blueprint $table) {
            $table->dropColumn('grace_minutes');
        });
    }
}

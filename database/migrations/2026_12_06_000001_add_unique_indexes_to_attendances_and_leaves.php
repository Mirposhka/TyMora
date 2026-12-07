<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class AddUniqueIndexesToAttendancesAndLeaves extends Migration
{
    public function up()
    {
        // Keep earliest row per (emp_id, date, type) before enforcing uniqueness.
        DB::statement('DELETE FROM attendances WHERE id NOT IN (SELECT MIN(id) FROM attendances GROUP BY emp_id, attendance_date, type)');
        DB::statement('DELETE FROM leaves WHERE id NOT IN (SELECT MIN(id) FROM leaves GROUP BY emp_id, leave_date, type)');

        Schema::table('attendances', function (Blueprint $table) {
            $table->unique(['emp_id', 'attendance_date', 'type'], 'attendances_emp_date_type_unique');
        });

        Schema::table('leaves', function (Blueprint $table) {
            $table->unique(['emp_id', 'leave_date', 'type'], 'leaves_emp_date_type_unique');
        });
    }

    public function down()
    {
        Schema::table('attendances', function (Blueprint $table) {
            $table->dropUnique('attendances_emp_date_type_unique');
        });

        Schema::table('leaves', function (Blueprint $table) {
            $table->dropUnique('leaves_emp_date_type_unique');
        });
    }
}

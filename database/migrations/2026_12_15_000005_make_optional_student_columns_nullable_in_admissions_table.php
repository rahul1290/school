<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

class MakeOptionalStudentColumnsNullableInAdmissionsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        if (DB::getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE admissions MODIFY dob DATE NULL');

            $varcharColumns = [
                'dob_words',
                'category',
                'caste',
                'gender',
                'nationality',
                'aadhaar_no',
                'apaar_id',
                'father_name',
                'father_aadhaar',
                'father_occupation',
                'father_mobile',
                'mother_name',
                'mother_aadhaar',
                'mother_occupation',
                'mother_mobile',
                'address_line_1',
                'state',
                'pin_code',
            ];

            foreach ($varcharColumns as $col) {
                DB::statement("ALTER TABLE admissions MODIFY {$col} VARCHAR(255) NULL");
            }
        }
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        // Intentionally left non-destructive so existing nullable student imports do not fail rollback.
    }
}

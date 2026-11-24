<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        DB::statement("ALTER TABLE tbl_pdsa_assignments DROP CONSTRAINT IF EXISTS tbl_pdsa_assignments_status_pdsa_check");
        DB::statement("ALTER TABLE tbl_pdsa_assignments ADD CONSTRAINT tbl_pdsa_assignments_status_pdsa_check CHECK (status_pdsa::text = ANY (ARRAY['assigned'::character varying, 'proses'::character varying, 'submitted'::character varying, 'revised'::character varying, 'approved'::character varying]::text[]))");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::statement("ALTER TABLE tbl_pdsa_assignments DROP CONSTRAINT IF EXISTS tbl_pdsa_assignments_status_pdsa_check");
        DB::statement("ALTER TABLE tbl_pdsa_assignments ADD CONSTRAINT tbl_pdsa_assignments_status_pdsa_check CHECK (status_pdsa::text = ANY (ARRAY['assigned'::character varying, 'submitted'::character varying, 'revised'::character varying, 'approved'::character varying]::text[]))");
    }
};

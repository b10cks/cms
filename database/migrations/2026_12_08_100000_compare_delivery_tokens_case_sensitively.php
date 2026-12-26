<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * `tokens.token` used the case-insensitive `ascii_general_ci`, so a token
     * matched in any letter case: `BLX_…` found the row of `blx_…`. A binary
     * collation compares byte for byte. SQLite already does.
     */
    public function up(): void
    {
        $this->collate('ascii_bin');
    }

    public function down(): void
    {
        $this->collate('ascii_general_ci');
    }

    private function collate(string $collation): void
    {
        if (! \in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            return;
        }

        DB::statement("ALTER TABLE tokens MODIFY token VARCHAR(150) CHARACTER SET ascii COLLATE {$collation} NOT NULL");
    }
};

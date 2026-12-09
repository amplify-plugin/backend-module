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
        $this->changeDescriptionColumn('longText');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $this->changeDescriptionColumn('text');
    }

    /**
     * MySQL rebuilds the products table to widen this column and re-checks every
     * foreign key while copying rows. Staging has brand_id values with no matching
     * brands row, which aborts that copy. Checks are off only for this statement.
     */
    private function changeDescriptionColumn(string $type): void
    {
        Schema::disableForeignKeyConstraints();

        try {
            Schema::table('products', function (Blueprint $table) use ($type) {
                $table->{$type}('description')->nullable()->change();
            });
        } finally {
            Schema::enableForeignKeyConstraints();
        }
    }
};

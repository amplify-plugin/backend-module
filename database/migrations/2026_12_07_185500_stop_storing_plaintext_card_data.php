<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Replace stored card numbers and CVC codes with a last-4 and a keyed hash.
     */
    public function up(): void
    {
        Schema::table('customer_credit_cards', function (Blueprint $table) {
            $table->string('last_four', 4)->nullable()->after('name');
            $table->string('number_hash', 64)->nullable()->after('last_four');
        });

        $key = (string) config('app.key');

        DB::table('customer_credit_cards')
            ->select(['id', 'number'])
            ->orderBy('id')
            ->lazy()
            ->each(function (object $card) use ($key): void {
                $digits = preg_replace('/\D/', '', (string) $card->number) ?? '';

                DB::table('customer_credit_cards')
                    ->where('id', $card->id)
                    ->update([
                        'last_four' => $digits === '' ? null : substr($digits, -4),
                        'number_hash' => $digits === '' ? null : hash_hmac('sha256', $digits, $key),
                        'number' => '',
                        'cvc' => '',
                    ]);
            });
    }

    /**
     * Reverse the schema change. Cleared card numbers cannot be restored.
     */
    public function down(): void
    {
        Schema::table('customer_credit_cards', function (Blueprint $table) {
            $table->dropColumn(['last_four', 'number_hash']);
        });
    }
};

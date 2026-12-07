<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('risks', function (Blueprint $table) {
            if (! Schema::hasColumn('risks', 'impact_desc')) {
                $table->text('impact_desc')->nullable()->after('cause');
            }

            if (! Schema::hasColumn('risks', 'status')) {
                $table->string('status')->default('Rencana')->after('due');
            }

            if (! Schema::hasColumn('risks', 'start_date')) {
                $table->date('start_date')->nullable()->after('due');
            }
        });

        if (Schema::getConnection()->getDriverName() !== 'sqlite') {
            Schema::table('risks', function (Blueprint $table) {
                $table->string('owner')->nullable()->change();
                $table->string('source')->nullable()->change();
            });
        }

        $categoryMap = [
            1 => 1,
            2 => 2,
            3 => 6,
            4 => 9,
            5 => 5,
            6 => 7,
            7 => 10,
            8 => 8,
            9 => 3,
            10 => 9,
            11 => 9,
            12 => 10,
            13 => 7,
            14 => 1,
        ];

        foreach ($categoryMap as $oldCategory => $newCategory) {
            DB::table('risks')->where('category', $oldCategory)->update(['category' => $newCategory]);
        }

        DB::table('risks')->whereNull('status')->update(['status' => 'Rencana']);

        $risks = DB::table('risks')
            ->join('users', 'risks.user_id', '=', 'users.id')
            ->select('risks.id', 'users.name as unit_name', 'risks.owner')
            ->get();

        foreach ($risks as $risk) {
            if (empty($risk->owner)) {
                DB::table('risks')->where('id', $risk->id)->update(['owner' => $risk->unit_name]);
            }
        }

        DB::table('risks')->whereNull('impact_desc')->update(['impact_desc' => '-']);
    }

    public function down(): void
    {
        Schema::table('risks', function (Blueprint $table) {
            $table->dropColumn(['impact_desc', 'status', 'start_date']);
        });

        if (Schema::getConnection()->getDriverName() !== 'sqlite') {
            Schema::table('risks', function (Blueprint $table) {
                $table->string('owner')->nullable(false)->change();
                $table->string('source')->nullable(false)->change();
            });
        }
    }
};

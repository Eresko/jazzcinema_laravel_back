<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddProCultureIdToFilmCopiesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('film_copies', function (Blueprint $table) {
            $table->unsignedBigInteger('pro_culture_id')->nullable()->after('is_pushkin');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('film_copies', function (Blueprint $table) {
            $table->dropColumn('pro_culture_id');
        });
    }
}

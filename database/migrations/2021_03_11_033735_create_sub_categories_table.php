<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class CreateSubCategoriesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        // MySQL may leave the table behind when CREATE succeeds but adding the
        // unique index fails. Recover that partial state on the next migrate.
        if (Schema::hasTable('sub_categories')) {
            if (DB::table('sub_categories')->whereRaw('CHAR_LENGTH(name) > 191')->exists()) {
                throw new RuntimeException('Cannot migrate sub_categories: a name exceeds 191 characters. Shorten it and retry.');
            }

            if (DB::table('sub_categories')->select('name')->groupBy('name')->havingRaw('COUNT(*) > 1')->exists()) {
                throw new RuntimeException('Cannot add the unique subcategory name index because duplicate names exist. Resolve duplicates and retry.');
            }

            DB::statement('ALTER TABLE `sub_categories` MODIFY `name` VARCHAR(191) NOT NULL');
            $index = DB::select("SHOW INDEX FROM `sub_categories` WHERE Key_name = 'slug'");
            if (empty($index)) {
                DB::statement('ALTER TABLE `sub_categories` ADD UNIQUE `slug` (`name`)');
            }
            return;
        }

        Schema::create('sub_categories', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique('slug');
            $table->foreignId('category_id');
            $table->text('image')->nullable();
            $table->text('title')->nullable();
            $table->text('description')->nullable();
            $table->boolean('status')->default(true);
            $table->timestamps();

            $table->foreign('category_id')->references('id')->on('categories')->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('sub_categories');
    }
}

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     php artisan migrate --path='/app/Modules/Management/EstateManagement/Project/Database/create_projects_table.php'
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('projects', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('tenant_id')->nullable()->index();   // SaaS: owning shop
            $table->string('title', 200)->nullable();
            $table->enum('project_stage', ['upcoming','ongoing','completed'])->nullable()->default('ongoing');
            $table->string('cover_image', 255)->nullable();
            $table->text('gallery')->nullable();
            $table->string('location', 150)->nullable();
            $table->string('address', 255)->nullable();
            $table->string('land_area', 60)->nullable();
            $table->integer('total_floors')->nullable();
            $table->integer('total_units')->nullable();
            $table->date('handover_date')->nullable();
            $table->double('starting_price')->nullable();
            $table->text('short_description')->nullable();
            $table->longtext('description')->nullable();
            $table->text('features')->nullable();
            $table->string('video_link', 255)->nullable();
            $table->text('map')->nullable();
            $table->string('brochure', 100)->nullable();
            $table->enum('is_featured', ['yes','no'])->nullable()->default('no');
            $table->integer('display_order')->nullable();

            $table->bigInteger('creator')->unsigned()->nullable();
            $table->string('slug', 50)->nullable();
            $table->enum('status', ['active', 'inactive'])->default('active');
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('projects');
    }
};
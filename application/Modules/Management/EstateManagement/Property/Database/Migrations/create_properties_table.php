<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     php artisan migrate --path='/app/Modules/Management/EstateManagement/Property/Database/create_properties_table.php'
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('properties', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('tenant_id')->nullable()->index();   // SaaS: owning shop
            $table->string('title', 200)->nullable();
            $table->bigInteger('property_type_id')->nullable();
            $table->bigInteger('project_id')->nullable();
            $table->bigInteger('agent_id')->nullable();
            $table->enum('purpose', ['sale','rent'])->nullable()->default('sale');
            $table->enum('availability', ['available','booked','sold','rented'])->nullable()->default('available');
            $table->double('price')->nullable();
            $table->string('price_note', 100)->nullable();
            $table->string('location', 150)->nullable();
            $table->string('address', 255)->nullable();
            $table->double('size_sqft')->nullable();
            $table->string('land_size', 60)->nullable();
            $table->integer('bedrooms')->nullable();
            $table->integer('bathrooms')->nullable();
            $table->integer('balconies')->nullable();
            $table->string('floor_no', 30)->nullable();
            $table->integer('parking')->nullable();
            $table->string('facing', 40)->nullable();
            $table->string('cover_image', 255)->nullable();
            $table->text('gallery')->nullable();
            $table->text('short_description')->nullable();
            $table->longtext('description')->nullable();
            $table->text('features')->nullable();
            $table->string('video_link', 255)->nullable();
            $table->text('map')->nullable();
            $table->enum('is_featured', ['yes','no'])->nullable()->default('no');

            $table->bigInteger('creator')->unsigned()->nullable();
            $table->string('slug', 50)->nullable();
            $table->enum('status', ['active', 'inactive'])->default('active');
            $table->timestamps();
            $table->index(['tenant_id', 'status', 'purpose']);
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('properties');
    }
};
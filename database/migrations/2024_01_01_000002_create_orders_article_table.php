<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders_article', function (Blueprint $table) {
            $table->increments('id');
            $table->integer('orders_id')->nullable()->index();
            $table->integer('article_id')->nullable()->index()->comment('ID коллекции');
            $table->double('amount')->comment('количество артикулов в ед. измерения');
            $table->double('price')->comment('Цена на момент оплаты заказа');
            $table->double('price_eur')->nullable()->comment('Цена в Евро по заказу');
            $table->string('currency', 3)->nullable();
            $table->string('measure', 2)->nullable();
            $table->date('delivery_time_min')->nullable();
            $table->date('delivery_time_max')->nullable();
            $table->double('weight')->comment('вес упаковки');
            $table->smallInteger('multiple_pallet')->nullable();
            $table->double('packaging_count')->comment('Количество кратно которому можно добавлять товар');
            $table->double('pallet')->comment('количество в палете на момент заказа');
            $table->double('packaging')->comment('количество в упаковке');
            $table->boolean('swimming_pool')->default(0)->comment('Плитка специально для бассейна');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('orders_article');
    }
};

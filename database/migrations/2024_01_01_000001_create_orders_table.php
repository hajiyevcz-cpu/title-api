<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->increments('id');
            $table->string('hash', 32)->comment('hash заказа');
            $table->integer('user_id')->nullable()->index();
            $table->string('token', 64)->comment('уникальный хеш пользователя');
            $table->string('number', 10)->nullable()->comment('Номер заказа');
            $table->integer('status')->default(1)->comment('Статус заказа');
            $table->string('email', 100)->nullable()->index();
            $table->smallInteger('vat_type')->default(0);
            $table->string('vat_number', 100)->nullable();
            $table->string('tax_number', 50)->nullable();
            $table->smallInteger('discount')->nullable();
            $table->double('delivery')->nullable();
            $table->smallInteger('delivery_type')->default(0)->nullable();
            $table->date('delivery_time_min')->nullable();
            $table->date('delivery_time_max')->nullable();
            $table->date('delivery_time_confirm_min')->nullable();
            $table->date('delivery_time_confirm_max')->nullable();
            $table->date('delivery_time_fast_pay_min')->nullable();
            $table->date('delivery_time_fast_pay_max')->nullable();
            $table->date('delivery_old_time_min')->nullable();
            $table->date('delivery_old_time_max')->nullable();
            $table->string('delivery_index', 20)->nullable();
            $table->integer('delivery_country')->nullable()->index();
            $table->string('delivery_region', 50)->nullable();
            $table->string('delivery_city', 200)->nullable();
            $table->string('delivery_address', 300)->nullable();
            $table->string('delivery_building', 200)->nullable();
            $table->string('delivery_phone_code', 20)->nullable();
            $table->string('delivery_phone', 20)->nullable();
            $table->smallInteger('sex')->nullable();
            $table->string('client_name', 255)->nullable();
            $table->string('client_surname', 255)->nullable();
            $table->string('company_name', 255)->nullable();
            $table->smallInteger('pay_type')->comment('Выбранный тип оплаты');
            $table->dateTime('pay_date_execution')->nullable();
            $table->dateTime('offset_date')->nullable();
            $table->smallInteger('offset_reason')->nullable();
            $table->dateTime('proposed_date')->nullable();
            $table->dateTime('ship_date')->nullable();
            $table->string('tracking_number', 50)->nullable();
            $table->string('manager_name', 20)->nullable();
            $table->string('manager_email', 30)->nullable();
            $table->string('manager_phone', 20)->nullable();
            $table->string('carrier_name', 50)->nullable();
            $table->string('carrier_contact_data', 255)->nullable();
            $table->string('locale', 5)->comment('локаль из которой был оформлен заказ');
            $table->double('cur_rate')->default(1)->nullable();
            $table->string('currency', 3)->default('EUR');
            $table->string('measure', 3)->default('m');
            $table->string('name', 200)->comment('Название заказа');
            $table->string('description', 1000)->nullable();
            $table->dateTime('create_date')->index();
            $table->dateTime('update_date')->nullable();
            $table->longText('warehouse_data')->nullable();
            $table->smallInteger('step')->default(1);
            $table->boolean('address_equal')->default(1)->nullable();
            $table->boolean('bank_transfer_requested')->nullable();
            $table->boolean('accept_pay')->nullable();
            $table->dateTime('cancel_date')->nullable();
            $table->double('weight_gross')->nullable();
            $table->boolean('product_review')->nullable();
            $table->smallInteger('mirror')->nullable();
            $table->boolean('process')->nullable();
            $table->dateTime('fact_date')->nullable();
            $table->smallInteger('entrance_review')->nullable();
            $table->boolean('payment_euro')->default(0)->nullable();
            $table->boolean('spec_price')->nullable();
            $table->boolean('show_msg')->nullable();
            $table->double('delivery_price_euro')->nullable();
            $table->integer('address_payer')->nullable();
            $table->dateTime('sending_date')->nullable();
            $table->smallInteger('delivery_calculate_type')->default(0)->nullable();
            $table->date('full_payment_date')->nullable();
            $table->longText('bank_details')->nullable();
            $table->string('delivery_apartment_office', 30)->nullable();
        });

        DB::statement("ALTER TABLE orders ADD INDEX IDX_4 (create_date, status)");
        DB::statement("ALTER TABLE orders ADD INDEX IDX_5 (hash)");
    }

    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};

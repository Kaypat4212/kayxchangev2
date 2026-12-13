<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {Schema::table('virtual_card_orders',fn(Blueprint $t)=>$t->text('requested_cardholder_name')->nullable());}
    public function down(): void {Schema::table('virtual_card_orders',fn(Blueprint $t)=>$t->dropColumn('requested_cardholder_name'));}
};

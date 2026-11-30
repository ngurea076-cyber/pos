<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE inventory_records MODIFY type ENUM('stock_intake','reseller_takeout','reseller_return','wholesaler_return','supplier_restock','customer_return','sale') NOT NULL");
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'mysql') {
            if (DB::table('inventory_records')->where('type', 'supplier_restock')->exists()) {
                throw new RuntimeException('Cannot remove supplier restock history while records exist.');
            }
            DB::statement("ALTER TABLE inventory_records MODIFY type ENUM('stock_intake','reseller_takeout','reseller_return','wholesaler_return','customer_return','sale') NOT NULL");
        }
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('places')) {
            Schema::create('places', function (Blueprint $table) {
                $table->id();
                $table->string('name');
                $table->boolean('is_active')->default(true);
                $table->foreignId('branch_id')->nullable();
                $table->unsignedInteger('sort_order')->default(0);
                $table->timestamps();
            });

            $defaultPlaces = [
                'Ground F',
                '2-Chair R',
                'Single Chair R-1',
                'Single Chair R-2',
                'Facial Room',
                'Massage Room 1',
                'Massage Room 2',
                'Executive Room',
                'Mani-Pedi Area',
            ];

            $now = now();
            foreach ($defaultPlaces as $index => $name) {
                DB::table('places')->insert([
                    'name' => $name,
                    'is_active' => true,
                    'branch_id' => null,
                    'sort_order' => $index + 1,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }

        if (!Schema::hasTable('pos_orders')) {
            Schema::create('pos_orders', function (Blueprint $table) {
                $table->id();
                $table->foreignId('branch_id')->nullable();
                $table->foreignId('customer_id')->constrained('customers')->cascadeOnDelete();
                $table->foreignId('place_id')->nullable()->constrained('places')->nullOnDelete();
                $table->string('place_name')->nullable();
                $table->foreignId('staff_id')->nullable()->constrained('staff')->nullOnDelete();
                $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->string('employee_name');
                $table->json('items');
                $table->decimal('subtotal', 12, 2)->default(0);
                $table->decimal('discount', 12, 2)->default(0);
                $table->decimal('total_amount', 12, 2)->default(0);
                $table->string('status', 30)->default('pending_payment');
                $table->foreignId('invoice_id')->nullable()->constrained('invoices')->nullOnDelete();
                $table->timestamp('paid_at')->nullable();
                $table->foreignId('paid_by_user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();

                $table->index(['status', 'created_at']);
                $table->index(['branch_id', 'status']);
            });
        }

        Schema::table('invoices', function (Blueprint $table) {
            if (!Schema::hasColumn('invoices', 'place_id')) {
                $table->foreignId('place_id')->nullable()->after('staff_names')->constrained('places')->nullOnDelete();
            }
            if (!Schema::hasColumn('invoices', 'place_name')) {
                $table->string('place_name')->nullable()->after('place_id');
            }
            if (!Schema::hasColumn('invoices', 'pos_order_id')) {
                $table->foreignId('pos_order_id')->nullable()->after('place_name')->constrained('pos_orders')->nullOnDelete();
            }
        });
    }

    public function down(): void
    {
        Schema::table('invoices', function (Blueprint $table) {
            if (Schema::hasColumn('invoices', 'pos_order_id')) {
                $table->dropConstrainedForeignId('pos_order_id');
            }
            if (Schema::hasColumn('invoices', 'place_name')) {
                $table->dropColumn('place_name');
            }
            if (Schema::hasColumn('invoices', 'place_id')) {
                $table->dropConstrainedForeignId('place_id');
            }
        });

        Schema::dropIfExists('pos_orders');
        Schema::dropIfExists('places');
    }
};


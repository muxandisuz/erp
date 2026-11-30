<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('activity_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('user_name');
            $table->string('module')->index();
            $table->string('action')->index();
            $table->text('description');
            $table->json('details')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->timestamps();
            $table->index('created_at');
        });

        // Mavjud ma'lumotlar bo'yicha boshlang'ich tarix yozuvlarini shakllantiramiz
        $admin = DB::table('users')->where('login', 'admin')->first();
        $adminId = $admin->id ?? null;
        $adminName = $admin->name ?? 'Bosh Administrator';

        foreach (DB::table('stock_receipts')->orderBy('id')->get() as $rc) {
            DB::table('activity_logs')->insert([
                'user_id' => $rc->created_by ?? $adminId,
                'user_name' => $adminName,
                'module' => 'Kirimlar',
                'action' => 'created',
                'description' => "{$rc->model_name} maxsulotidan {$rc->boxes_count} quti ({$rc->total_quantity} dona) kirim qilindi.",
                'details' => json_encode(['summa' => (float) $rc->total_cost, 'sana' => $rc->received_date]),
                'created_at' => $rc->created_at ?? now(),
                'updated_at' => $rc->updated_at ?? now(),
            ]);
        }

        foreach (DB::table('sales')->orderBy('id')->get() as $sale) {
            DB::table('activity_logs')->insert([
                'user_id' => $sale->created_by ?? $adminId,
                'user_name' => $adminName,
                'module' => 'Sotuvlar',
                'action' => 'created',
                'description' => "Sotuv ({$sale->invoice_number}) amalga oshirildi — {$sale->total_boxes} quti, jami ".number_format((float) $sale->total_amount, 0, '.', ' ')." so'm.",
                'details' => json_encode([
                    'invoice' => $sale->invoice_number,
                    'total' => (float) $sale->total_amount,
                    'paid' => (float) $sale->paid_amount,
                    'debt' => (float) $sale->debt_amount,
                ]),
                'created_at' => $sale->created_at ?? now(),
                'updated_at' => $sale->updated_at ?? now(),
            ]);
        }

        foreach (DB::table('expenses')->orderBy('id')->get() as $exp) {
            DB::table('activity_logs')->insert([
                'user_id' => $exp->created_by ?? $adminId,
                'user_name' => $adminName,
                'module' => 'Xarajatlar',
                'action' => 'created',
                'description' => "'{$exp->title}' xarajati kiritildi (".number_format((float) $exp->amount, 0, '.', ' ')." so'm).",
                'details' => json_encode(['category' => $exp->category, 'amount' => (float) $exp->amount]),
                'created_at' => $exp->created_at ?? now(),
                'updated_at' => $exp->updated_at ?? now(),
            ]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('activity_logs');
    }
};

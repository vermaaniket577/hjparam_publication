<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AccountDeletionRequest extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'name',
        'email',
        'reason',
        'status',
        'admin_notes',
        'processed_by',
        'processed_at',
    ];

    protected $casts = [
        'processed_at' => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function processor()
    {
        return $this->belongsTo(User::class, 'processed_by');
    }

    /**
     * Ensure table exists even if artisan migrate hasn't been executed on shared hosting.
     */
    public static function ensureTableExists(): void
    {
        try {
            if (!Schema::hasTable('account_deletion_requests')) {
                Schema::create('account_deletion_requests', function (Blueprint $table) {
                    $table->id();
                    $table->unsignedBigInteger('user_id')->nullable()->index();
                    $table->string('name');
                    $table->string('email')->index();
                    $table->text('reason')->nullable();
                    $table->string('status', 32)->default('pending')->index();
                    $table->text('admin_notes')->nullable();
                    $table->unsignedBigInteger('processed_by')->nullable();
                    $table->timestamp('processed_at')->nullable();
                    $table->timestamps();
                });
            }
        } catch (\Throwable $e) {
            // Silently continue if restricted
        }
    }
}

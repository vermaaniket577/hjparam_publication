<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Page extends Model
{
    use HasFactory;

    protected $fillable = ['title', 'slug', 'category', 'content', 'meta_title', 'meta_description', 'active', 'sort_order'];


    protected $casts = [
        'active' => 'boolean',
        'sort_order' => 'integer',
    ];

    /**
     * Ensure core legal/account pages exist in the database so they can be managed from Admin Panel.
     */
    public static function ensureLegalPagesExist(): void
    {
        try {
            if (!\Illuminate\Support\Facades\Schema::hasTable('pages')) {
                return;
            }

            $defaults = [
                [
                    'category' => 'info',
                    'slug' => 'privacy',
                    'title' => 'Privacy Policy',
                    'meta_title' => 'Privacy Policy | HJParam Publication',
                    'meta_description' => 'Official privacy policy of HJParam Publication. Learn how we collect, use, and protect your personal and research data.',
                    'sort_order' => 1,
                ],
                [
                    'category' => 'info',
                    'slug' => 'terms',
                    'title' => 'Terms of Service',
                    'meta_title' => 'Terms of Service | HJParam Publication',
                    'meta_description' => 'Official Terms of Service for HJParam Publication. Review the terms governing account usage, manuscript submissions, peer review, and open access publishing.',
                    'sort_order' => 2,
                ],
                [
                    'category' => 'info',
                    'slug' => 'delete-account',
                    'title' => 'Delete Account',
                    'meta_title' => 'Delete Account | HJParam Publication',
                    'meta_description' => 'Permanently delete your HJParam Publication account or submit a data and account deletion request.',
                    'sort_order' => 3,
                ],
            ];

            foreach ($defaults as $item) {
                static::firstOrCreate(
                    ['category' => $item['category'], 'slug' => $item['slug']],
                    [
                        'title' => $item['title'],
                        'meta_title' => $item['meta_title'],
                        'meta_description' => $item['meta_description'],
                        'content' => null,
                        'active' => true,
                        'sort_order' => $item['sort_order'],
                    ]
                );
            }
        } catch (\Throwable $e) {
            // Silently ignore if DB is not ready
        }
    }
}

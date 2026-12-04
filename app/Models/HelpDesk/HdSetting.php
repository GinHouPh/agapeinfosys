<?php

namespace App\Models\HelpDesk;

use Illuminate\Database\Eloquent\Model;

class HdSetting extends Model
{
    protected $table = 'hd_settings';

    protected $fillable = [
        'key',
        'value',
    ];

    protected function casts(): array
    {
        return [
            'value' => 'array',
        ];
    }

    public static function getValue(string $key, mixed $default = null): mixed
    {
        $record = static::query()->where('key', $key)->first();

        return $record ? $record->value : $default;
    }

    public static function setValue(string $key, mixed $value): void
    {
        static::query()->updateOrCreate(
            ['key' => $key],
            ['value' => $value],
        );
    }

    /**
     * @return array<string, mixed>
     */
    public static function defaults(): array
    {
        return [
            'brand_name' => config('app.name', 'Agape HelpDesk'),
            'public_knowledge_base' => true,
            'prefer_knowledge_base' => true,
            'allow_anonymous_article_voting' => true,
            'auto_close_tickets' => true,
            'auto_close_after_days' => 7,
            'is_feedback_mandatory' => false,
            'enable_comment_reactions' => true,
            'enable_outside_hours_banner' => true,
            'outside_working_hours_message' => 'Our support team is currently outside working hours. Your ticket is logged and will be prioritized when we are back online.',
            'kb_banner_title' => 'How can we help you today?',
            'kb_banner_subtitle' => 'Search our knowledge base or raise a support ticket with our engineering team.',
            'ticket_reopen_status' => 'open',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function allSettings(): array
    {
        $stored = static::query()->pluck('value', 'key')->all();

        return array_merge(static::defaults(), $stored);
    }
}

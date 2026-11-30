<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PlatformAiSetting extends Model
{
    public const PROVIDERS = ['groq' => 'Groq', 'gemini' => 'Gemini'];

    protected $fillable = ['id', 'enabled', 'groq_api_key', 'groq_model', 'gemini_api_key', 'gemini_model'];

    protected $hidden = ['groq_api_key', 'gemini_api_key'];

    protected $attributes = [
        'enabled' => false,
        'groq_model' => 'openai/gpt-oss-20b',
        'gemini_model' => 'gemini-3.5-flash-lite',
    ];

    protected function casts(): array
    {
        return ['enabled' => 'boolean', 'groq_api_key' => 'encrypted', 'gemini_api_key' => 'encrypted'];
    }

    public static function current(): self
    {
        return static::firstOrCreate(['id' => 1]);
    }
}

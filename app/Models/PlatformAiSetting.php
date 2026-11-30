<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PlatformAiSetting extends Model
{
    public const PROVIDERS = ['groq' => 'Groq', 'gemini' => 'Gemini'];

    protected $fillable = ['id', 'enabled', 'groq_api_key', 'groq_model', 'gemini_api_key', 'gemini_model', 'vision_enabled', 'vision_url', 'vision_token', 'vision_model',
        'vision_match_threshold', 'vision_candidate_threshold', 'vision_match_margin'];

    protected $hidden = ['groq_api_key', 'gemini_api_key', 'vision_token'];

    protected $attributes = [
        'enabled' => false,
        'vision_enabled' => false,
        'vision_model' => 'Qdrant/clip-ViT-B-32-vision',
        'vision_match_threshold' => 0.9,
        'vision_candidate_threshold' => 0.75,
        'vision_match_margin' => 0.05,
        'groq_model' => 'openai/gpt-oss-20b',
        'gemini_model' => 'gemini-3.5-flash-lite',
    ];

    protected function casts(): array
    {
        return ['enabled' => 'boolean', 'groq_api_key' => 'encrypted', 'gemini_api_key' => 'encrypted',
            'vision_enabled' => 'boolean', 'vision_token' => 'encrypted',
            'vision_match_threshold' => 'float', 'vision_candidate_threshold' => 'float', 'vision_match_margin' => 'float'];
    }

    public static function current(): self
    {
        return static::firstOrCreate(['id' => 1]);
    }
}

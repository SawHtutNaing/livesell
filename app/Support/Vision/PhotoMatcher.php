<?php

namespace App\Support\Vision;

use App\Models\Item;
use App\Models\ItemPhoto;
use App\Models\PlatformAiSetting;
use App\Support\Tenancy;

class PhotoMatcher
{
    public function hasReferences(string $model): bool
    {
        return Tenancy::id() && ItemPhoto::where('status', 'ready')->where('model', $model)->exists();
    }

    public function match(array $vector, PlatformAiSetting $settings): array
    {
        $none = ['matches' => collect(), 'certain' => false, 'score' => null];
        if (! Tenancy::id() || ! array_is_list($vector) || count($vector) !== VisionClient::DIMENSIONS) {
            return $none;
        }
        $scores = [];
        foreach (ItemPhoto::query()->where('status', 'ready')->where('model', $settings->vision_model)
            ->select(['id', 'item_id', 'vector'])->cursor() as $photo) {
            $candidate = $photo->vector;
            if (! is_array($candidate) || ! array_is_list($candidate) || count($candidate) !== count($vector)) {
                continue;
            }
            $dot = 0.0;
            $a = 0.0;
            $b = 0.0;
            foreach ($vector as $i => $value) {
                if (! is_numeric($value) || ! is_numeric($candidate[$i])) {
                    continue 2;
                }
                $dot += $value * $candidate[$i];
                $a += $value * $value;
                $b += $candidate[$i] * $candidate[$i];
            }
            if ($a <= 0 || $b <= 0) {
                continue;
            }
            $score = $dot / sqrt($a * $b);
            if (! is_finite($score)) {
                continue;
            }
            $scores[$photo->item_id] = max($scores[$photo->item_id] ?? -1, min(1, $score));
        }
        arsort($scores);
        if (! $scores) {
            return $none;
        }
        $values = array_values($scores);
        $certain = $values[0] >= $settings->vision_match_threshold
            && (count($values) === 1 || $values[0] - $values[1] >= $settings->vision_match_margin);
        $ids = array_keys(array_filter($scores, fn ($s) => $s >= $settings->vision_candidate_threshold));
        $ids = array_slice($ids, 0, $certain ? 1 : 3);
        $items = Item::whereKey($ids)->get()->keyBy('id');

        return ['matches' => collect($ids)->map(fn ($id) => $items[$id] ?? null)->filter()->values(),
            'certain' => $certain, 'score' => round($values[0], 4)];
    }
}

<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class ItemPhoto extends Model
{
    use BelongsToTenant;

    protected $fillable = ['item_id', 'path', 'mime', 'sha256', 'width', 'height'];

    protected $hidden = ['vector'];

    protected $attributes = ['status' => 'pending'];

    protected function casts(): array
    {
        return ['vector' => 'array', 'quality' => 'array', 'indexed_at' => 'datetime'];
    }

    protected static function booted(): void
    {
        static::creating(function (ItemPhoto $photo) {
            $photo->tenant_id = Item::findOrFail($photo->item_id)->tenant_id;
        });
        static::deleted(function (ItemPhoto $photo) {
            $path = $photo->path;
            DB::afterCommit(fn () => Storage::disk('local')->delete($path));
        });
    }

    public function item()
    {
        return $this->belongsTo(Item::class);
    }
}

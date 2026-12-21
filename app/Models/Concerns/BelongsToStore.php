<?php

namespace App\Models\Concerns;

trait BelongsToStore
{
    // naya record apne aap login user ke current store ka ho jata hai
    protected static function bootBelongsToStore(): void
    {
        static::creating(function ($model) {
            if (! $model->store_id) {
                $model->store_id = auth()->user()?->currentStoreId();
            }
        });
    }
}
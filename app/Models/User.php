<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
            'is_admin'  => 'boolean',
            'valid_till' => 'date',
            'stores_until' => 'date',
        ];
    }

    protected ?int $storeIdCache = null;

    // staff ho to owner ki id, owner ho to apni
    public function accountId(): int
    {
        return (int) ($this->owner_id ?: $this->id);
    }

    public function isStaff(): bool
    {
        return ! is_null($this->owner_id);
    }

    // abhi kaun sa store khula hai
    public function currentStoreId(): ?int
    {
        if ($this->storeIdCache !== null) {
            return $this->storeIdCache ?: null;
        }

        if ($this->owner_id) {
            $id = (int) $this->store_id;
        } else {
            $ids = Store::where('user_id', $this->id)->orderBy('id')->pluck('id');

            if ($ids->isEmpty()) {
                $ids = collect([Store::create(['user_id' => $this->id, 'name' => $this->name])->id]);
            }

            $picked = (app()->runningInConsole() || ! $this->hasStoreFeature())
                ? 0
                : (int) session('current_store_id', 0);
            $id     = (int) ($ids->contains($picked) ? $picked : $ids->first());
        }

        $this->storeIdCache = $id;

        return $id ?: null;
    }

    // ye record isi account ke isi store ka hai?
    public function owns(Model $model): bool
    {
        return (int) $model->user_id === $this->accountId()
            && (int) $model->store_id === (int) $this->currentStoreId();
    }

    private function accountStub(): self
    {
        $stub = new self();
        $stub->forceFill(['id' => $this->accountId()]);
        $stub->exists = true;

        return $stub;
    }

    private function inStore(string $related): HasMany
    {
        $table = (new $related())->getTable();

        return $this->accountStub()
            ->hasMany($related, 'user_id')
            ->where($table . '.store_id', $this->currentStoreId());
    }

    // ye 4 sirf current store ka data deti hain
    public function products(): HasMany
    {
        return $this->inStore(Product::class);
    }

    public function customers(): HasMany
    {
        return $this->inStore(Customer::class);
    }

    public function invoices(): HasMany
    {
        return $this->inStore(Invoice::class);
    }

    public function purchases(): HasMany
    {
        return $this->inStore(Purchase::class);
    }

    public function businessProfile(): HasOne
    {
        $store = new Store();
        $store->forceFill(['id' => $this->currentStoreId()]);
        $store->exists = true;

        return $store->hasOne(BusinessProfile::class, 'store_id');
    }

    // ye sab stores ka milakar (admin panel ke liye)
    public function stores(): HasMany
    {
        return $this->hasMany(Store::class);
    }

    public function ownedProducts(): HasMany
    {
        return $this->hasMany(Product::class);
    }

    public function ownedCustomers(): HasMany
    {
        return $this->hasMany(Customer::class);
    }

    public function ownedInvoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }

    public function ownedPurchases(): HasMany
    {
        return $this->hasMany(Purchase::class);
    }

    protected ?bool $storeFeatureCache = null;
    protected ?User $ownerCache = null;
    protected bool $ownerLoaded = false;

    // owner ho to khud, staff ho to uska owner
    public function accountOwner(): ?self
    {
        if (! $this->owner_id) {
            return $this;
        }

        if (! $this->ownerLoaded) {
            $this->ownerCache  = self::find($this->owner_id);
            $this->ownerLoaded = true;
        }

        return $this->ownerCache;
    }

    // multi-store (premium) chalu hai? staff ke liye owner ka dekhta hai
    public function hasStoreFeature(): bool
    {
        if ($this->storeFeatureCache !== null) {
            return $this->storeFeatureCache;
        }

        $owner = $this->accountOwner();

        $on = $owner
            && ($owner->is_admin || ($owner->stores_until && $owner->stores_until->gte(now()->startOfDay())));

        return $this->storeFeatureCache = (bool) $on;
    }

    // app chala sakta hai? staff ke liye: khud active + owner active + owner ka premium chalu
    public function hasAccess(): bool
    {
        if (! $this->is_active) {
            return false;
        }

        if (! $this->owner_id) {
            return true;
        }

        $owner = $this->accountOwner();

        return $owner && $owner->is_active && $this->hasStoreFeature();
    }

    protected ?string $storeNameCache = null;

    public function currentStoreName(): ?string
    {
        if ($this->storeNameCache === null) {
            $this->storeNameCache = (string) Store::whereKey($this->currentStoreId())->value('name');
        }

        return $this->storeNameCache !== '' ? $this->storeNameCache : null;
    }
}

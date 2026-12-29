<?php
 
namespace App\Models;
 
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Illuminate\Support\Collection;
 
class User extends Authenticatable
{
    use HasApiTokens, Notifiable;
 
    public const ROLE_LABEL = ['admin' => 'Admin', 'apoteker' => 'Apoteker', 'ttk' => 'TTK'];
 
    protected $fillable = ['name', 'username', 'email', 'phone', 'password', 'role', 'status', 'last_login_at', 'pharmacy_name', 'sia_number', 'city', 'address'];
 
    protected $hidden = ['password', 'remember_token'];
 
    private ?Collection $permissionCache = null;
 
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'last_login_at' => 'datetime',
            'password' => 'hashed',
        ];
    }
 
    public function shifts(): HasMany
    {
        return $this->hasMany(Shift::class);
    }
 
    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }
 
    /** Apoteker dan TTK bekerja per shift; Admin tidak. */
    public function usesShift(): bool
    {
        return in_array($this->role, ['apoteker', 'ttk'], true);
    }
 
    public function canAccess(string $module, bool $manage = false): bool
    {
        if ($this->isAdmin()) {
            return true;
        }
 
        $this->permissionCache ??= RolePermission::where('role', $this->role)->get()->keyBy('module');
        $permission = $this->permissionCache->get($module);
 
        return $permission && ($manage ? $permission->can_manage : $permission->can_view);
    }
 
    public function roleLabel(): string
    {
        return self::ROLE_LABEL[$this->role] ?? $this->role;
    }
}
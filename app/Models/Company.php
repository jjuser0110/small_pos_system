<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Company extends Model
{
    use HasFactory;
    use SoftDeletes;

    protected $fillable = [
        'branch_id',
        'company_name',
        'company_code',
        'domain',
        'logo',
    ];

    /** Uploaded logos live here, inside public/ (no storage:link needed). */
    public const LOGO_DIR = 'uploads/company-logos';

    /** The logo shown when a company has not uploaded its own. */
    public const DEFAULT_LOGO = 'assets/logo-fsmart.svg';

    /** This company's own logo URL, or null when it uses the default. */
    public function logoUrl(): ?string
    {
        if (!$this->logo || !is_file(public_path($this->logo))) {
            return null;
        }

        return asset($this->logo) . '?v=' . filemtime(public_path($this->logo));
    }

    /** The company whose domain this page is opened on (looked up once per request). */
    public static function forHost(?string $host = null): ?self
    {
        static $found = [];
        $host = self::normalizeDomain($host ?? request()->getHost());
        if ($host === null) {
            return null;
        }
        if (!array_key_exists($host, $found)) {
            $found[$host] = self::where('domain', $host)->first();
        }

        return $found[$host];
    }

    /** Logo for the current domain: its company's uploaded logo, else the default FsMart logo. */
    public static function currentLogoUrl(): string
    {
        try {
            $url = self::forHost()?->logoUrl();
        } catch (\Throwable $e) {
            $url = null;   // e.g. before the migration has run
        }

        return $url ?? asset(self::DEFAULT_LOGO) . '?v=2';
    }

    /** Store domains as a bare lowercase host: "https://www.ShopA.com/" -> "shopa.com". */
    public static function normalizeDomain(?string $value): ?string
    {
        $value = strtolower(trim((string) $value));
        if ($value === '') {
            return null;
        }
        $value = preg_replace('#^[a-z]+://#', '', $value);   // scheme
        $value = preg_replace('#[/?\#].*$#', '', $value);    // path, query
        $value = preg_replace('#:\d+$#', '', $value);        // port
        $value = preg_replace('#^www\.#', '', $value);

        return $value === '' ? null : $value;
    }

    public function setDomainAttribute($value): void
    {
        $this->attributes['domain'] = self::normalizeDomain($value);
    }

    /** Does a request host belong to this company? (www. and port are ignored) */
    public function matchesHost(?string $host): bool
    {
        return $this->domain !== null && self::normalizeDomain($host) === $this->domain;
    }

    public function branch()
    {
        return $this->belongsTo('App\Models\Branch')->withTrashed();
    }
    
    public function categories()
    {
        return $this->hasMany('App\Models\Product');
    }
    
    public function users()
    {
        return $this->hasMany('App\Models\User');
    }
}

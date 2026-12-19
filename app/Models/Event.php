<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Event extends Model
{
    use HasFactory;

    public const ALLOWED_BANNERS = [
        'images/events/workshop-laravel.jpg' => 'Workshop Laravel & REST API',
        'images/events/seminar-ai.jpg' => 'Seminar Nasional AI',
        'images/events/bootcamp-figma.jpg' => 'Bootcamp Figma UI/UX',
        'images/events/webinar-cyber.jpg' => 'Webinar Keamanan Siber',
        'images/events/talkshow-umkm.jpg' => 'Talkshow UMKM Go Digital',
        'images/events/kelas-deploy.jpg' => 'Kelas Deploy Laravel & MySQL',
        'images/events/default-seminar.jpg' => 'Default Banner SeminarKu',
    ];

    protected $fillable = [
        'kategori_event_id',
        'judul',
        'slug',
        'deskripsi',
        'pembicara',
        'lokasi',
        'tanggal_mulai',
        'tanggal_selesai',
        'kuota',
        'harga',
        'banner',
        'status',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_mulai' => 'datetime',
            'tanggal_selesai' => 'datetime',
            'kuota' => 'integer',
            'harga' => 'integer',
        ];
    }

    public function kategoriEvent(): BelongsTo
    {
        return $this->belongsTo(KategoriEvent::class, 'kategori_event_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function pendaftarans(): HasMany
    {
        return $this->hasMany(Pendaftaran::class);
    }

    public function activeRegistrationsCount(): int
    {
        if (isset($this->terdaftar_count)) {
            return (int) $this->terdaftar_count;
        }

        return $this->pendaftarans()->where('status', '!=', 'dibatalkan')->count();
    }

    public function sisaKuota(): int
    {
        return max(0, $this->kuota - $this->activeRegistrationsCount());
    }

    public function isGratis(): bool
    {
        return $this->harga === 0;
    }

    public function sudahLewat(): bool
    {
        return $this->tanggal_mulai->isPast();
    }

    public static function sanitizeBannerPath(?string $path): ?string
    {
        if (! $path) {
            return null;
        }

        $clean = ltrim(str_replace('\\', '/', trim($path)), '/');

        if (! str_starts_with($clean, 'images/events/') || str_contains($clean, '..')) {
            return null;
        }

        return preg_match('/^images\/events\/[a-zA-Z0-9._-]+\.(jpg|jpeg|png)$/i', $clean)
            ? $clean
            : null;
    }

    public function bannerPath(): string
    {
        $sanitized = self::sanitizeBannerPath($this->banner);
        if ($sanitized && file_exists(public_path($sanitized))) {
            return $sanitized;
        }

        $key = Str::lower(($this->slug ?? '').' '.($this->judul ?? ''));

        if (str_contains($key, 'laravel') && ! str_contains($key, 'deploy')) {
            return 'images/events/workshop-laravel.jpg';
        }
        if (str_contains($key, 'deploy') || str_contains($key, 'hosting')) {
            return 'images/events/kelas-deploy.jpg';
        }
        if (str_contains($key, 'figma') || str_contains($key, 'ui/ux') || str_contains($key, 'ui-ux')) {
            return 'images/events/bootcamp-figma.jpg';
        }
        if (str_contains($key, 'cyber') || str_contains($key, 'siber') || str_contains($key, 'keamanan')) {
            return 'images/events/webinar-cyber.jpg';
        }
        if (str_contains($key, 'umkm') || str_contains($key, 'digital')) {
            return 'images/events/talkshow-umkm.jpg';
        }
        if (preg_match('/\bai\b/', $key) || str_contains($key, 'kecerdasan')) {
            return 'images/events/seminar-ai.jpg';
        }

        return 'images/events/default-seminar.jpg';
    }

    public function bannerUrl(): string
    {
        return asset($this->bannerPath());
    }
}

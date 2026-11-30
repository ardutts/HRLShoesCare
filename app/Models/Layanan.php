<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Layanan extends Model
{
    use HasFactory;

    /**
     * Nama tabel yang digunakan model ini.
     *
     * @var string
     */
    protected $table = 'layanan';

    /**
     * Primary key tabel (bukan "id").
     *
     * @var string
     */
    protected $primaryKey = 'id_layanan';

    /**
     * Primary key bertipe auto increment integer.
     *
     * @var bool
     */
    public $incrementing = true;

    /**
     * Tipe data primary key.
     *
     * @var string
     */
    protected $keyType = 'int';

    /**
     * Atribut yang dapat diisi secara massal.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'nama_layanan',
        'deskripsi',
        'harga',
        'estimasi_pengerjaan',
        'gambar',
        'is_aktif',
    ];

    /**
     * Casting atribut.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'harga' => 'decimal:2',
        'is_aktif' => 'boolean',
    ];

    /**
     * Nama berkas alternatif untuk layanan tertentu.
     *
     * Sebagian berkas di public/image/layanan/ memakai nama singkat yang
     * tidak dapat diturunkan otomatis dari nama_layanan, sehingga
     * dipetakan eksplisit di sini (kunci: nama_layanan huruf kecil).
     *
     * @var array<string, string>
     */
    protected const IMAGE_ALIAS = [
        'glue minor repair' => 'glue',
    ];

    /**
     * URL foto layanan yang diunggah, atau foto bawaan berdasarkan nama.
     *
     * Foto bawaan dicari berurutan (ekstensi .jpg):
     *   1) alias pada IMAGE_ALIAS, mis. "Glue Minor Repair" -> glue.jpg
     *   2) nama layanan tanpa pemisah, mis. "Fast Clean"  -> fastclean.jpg
     *   3) hasil slug standar,        mis. "Fast Clean"  -> fast-clean.jpg
     *
     * Jika tidak ada berkas yang cocok, accessor mengembalikan null
     * sehingga view dapat menampilkan placeholder.
     *
     * @return string|null
     */
    public function getImageUrlAttribute(): ?string
    {
        if ($this->gambar) {
            return asset('storage/' . $this->gambar);
        }

        foreach ($this->imageFileNameCandidates() as $nama) {
            $relativePath = 'image/layanan/' . $nama . '.jpg';

            if (file_exists(public_path($relativePath))) {
                return asset($relativePath);
            }
        }

        return null;
    }

    /**
     * Daftar kandidat nama berkas (tanpa ekstensi) untuk layanan ini.
     *
     * Urutan menentukan prioritas: alias lebih diutamakan daripada nama
     * otomatis, sehingga penamaan manual tetap menang.
     *
     * @return array<int, string>
     */
    protected function imageFileNameCandidates(): array
    {
        $slug = Str::slug($this->nama_layanan);

        return array_values(array_unique(array_filter([
            static::IMAGE_ALIAS[Str::lower($this->nama_layanan)] ?? null,
            str_replace('-', '', $slug),
            $slug,
        ])));
    }

    /**
     * Harga yang sudah diformat ke Rupiah.
     *
     * Nilai harga di database tetap berupa angka (decimal). Nilai 0
     * dianggap sebagai "belum ditentukan" sehingga tidak menampilkan
     * harga fiktif.
     *
     * @return string
     */
    public function getHargaRupiahAttribute(): string
    {
        if ((float) $this->harga <= 0) {
            return 'Belum ditentukan';
        }

        return 'Rp ' . number_format((float) $this->harga, 0, ',', '.');
    }

    /**
     * Rincian pesanan yang menggunakan layanan ini.
     */
    public function detailPesanan()
    {
        return $this->hasMany(DetailPesanan::class, 'id_layanan', 'id_layanan');
    }

    /**
     * Label status layanan untuk ditampilkan.
     *
     * @return string
     */
    public function getStatusLayananAttribute(): string
    {
        return $this->is_aktif ? 'Aktif' : 'Tidak Aktif';
    }

    /**
     * Layanan yang aktif (dapat dipesan customer).
     */
    public function scopeAktif($query)
    {
        return $query->where('is_aktif', true);
    }
}

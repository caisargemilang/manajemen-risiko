<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Risk extends Model
{
    protected $guarded = [];
    protected $casts = ['due' => 'date'];

    // [singkatan kode, nama kategori] -> indeks 1..14
    public const CATEGORIES = [
        1 => ['STR', 'Risiko Strategis'],
        2 => ['AKM', 'Risiko Akademik & Mutu Pendidikan'],
        3 => ['KEU', 'Risiko Keuangan'],
        4 => ['OPS', 'Risiko Operasional'],
        5 => ['SDM', 'Risiko SDM'],
        6 => ['HUK', 'Risiko Kepatuhan & Hukum'],
        7 => ['REP', 'Risiko Reputasi'],
        8 => ['TIK', 'Risiko Teknologi Informasi & Data'],
        9 => ['LIT', 'Risiko Penelitian, Inovasi & PkM'],
        10 => ['SAR', 'Risiko Sarana, Prasarana & Aset'],
        11 => ['K3', 'Risiko K3, Keselamatan & Lingkungan'],
        12 => ['MIT', 'Risiko Kemitraan & Pihak Ketiga'],
        13 => ['TKG', 'Risiko Tata Kelola, Integritas & Fraud'],
        14 => ['EKS', 'Risiko Eksternal & Keberlanjutan'],
    ];

    public const LIKELIHOOD = [1 => 'Sangat jarang', 2 => 'Jarang', 3 => 'Mungkin', 4 => 'Sering', 5 => 'Hampir pasti'];
    public const IMPACT = [1 => 'Sangat rendah', 2 => 'Kecil', 3 => 'Sedang', 4 => 'Besar', 5 => 'Sangat besar'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function getInherentScoreAttribute(): int
    {
        return $this->li * $this->ii;
    }

    public function getResidualScoreAttribute(): int
    {
        return $this->lr * $this->ir;
    }

    public function getCategoryNameAttribute(): string
    {
        return sprintf('KR-%02d %s', $this->category, self::CATEGORIES[$this->category][1]);
    }

    /** Level sesuai matriks ITPLN: [label, warna] */
    public static function level(int $score): array
    {
        return match (true) {
            $score <= 3 => ['Sangat rendah', '#7cc24a'],
            $score <= 6 => ['Rendah', '#b6dd62'],
            $score <= 9 => ['Moderat', '#ffe933'],
            $score <= 14 => ['Tinggi', '#ffb81c'],
            default => ['Ekstrem', '#ee3b2f'],
        };
    }

    /** Buat kode risiko berikutnya, mis. ITPLN-STR-01 */
    public static function nextCode(int $category): string
    {
        $n = self::where('category', $category)->count() + 1;
        do {
            $code = sprintf('ITPLN-%s-%02d', self::CATEGORIES[$category][0], $n++);
        } while (self::where('code', $code)->exists());

        return $code;
    }
}

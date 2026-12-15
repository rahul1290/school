<?php

namespace App\Models;

use App\Services\EnrollmentService;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Admission extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected static function booted()
    {
        static::saved(function (Admission $admission) {
            app(EnrollmentService::class)->syncAdmission($admission);
        });
    }

    public function academicSession()
    {
        return $this->belongsTo(AcademicSession::class);
    }

    public function enrollments()
    {
        return $this->hasMany(StudentEnrollment::class);
    }

    public function marks()
    {
        return $this->hasMany(StudentMark::class);
    }

    /**
     * Compute accurate DOB in words from the stored date of birth.
     */
    public function getDobInWordsAttribute(): string
    {
        if (empty($this->dob)) {
            return (string) ($this->dob_words ?? '');
        }

        try {
            $date = \Carbon\Carbon::parse($this->dob);
        } catch (\Throwable $e) {
            return (string) ($this->dob_words ?? '');
        }

        $ordinals = [
            1 => 'First', 2 => 'Second', 3 => 'Third', 4 => 'Fourth', 5 => 'Fifth',
            6 => 'Sixth', 7 => 'Seventh', 8 => 'Eighth', 9 => 'Ninth', 10 => 'Tenth',
            11 => 'Eleventh', 12 => 'Twelfth', 13 => 'Thirteenth', 14 => 'Fourteenth', 15 => 'Fifteenth',
            16 => 'Sixteenth', 17 => 'Seventeenth', 18 => 'Eighteenth', 19 => 'Nineteenth', 20 => 'Twentieth',
            21 => 'Twenty-first', 22 => 'Twenty-second', 23 => 'Twenty-third', 24 => 'Twenty-fourth', 25 => 'Twenty-fifth',
            26 => 'Twenty-sixth', 27 => 'Twenty-seventh', 28 => 'Twenty-eighth', 29 => 'Twenty-ninth', 30 => 'Thirtieth',
            31 => 'Thirty-first',
        ];

        $dayStr = $ordinals[(int) $date->day] ?? (string) $date->day;
        $monthStr = $date->format('F');
        $yearStr = trim($this->numberToWords((int) $date->year));

        return "{$dayStr} of {$monthStr} {$yearStr}";
    }

    protected function numberToWords(int $num): string
    {
        $ones = [
            '', 'One ', 'Two ', 'Three ', 'Four ', 'Five ', 'Six ', 'Seven ', 'Eight ', 'Nine ',
            'Ten ', 'Eleven ', 'Twelve ', 'Thirteen ', 'Fourteen ', 'Fifteen ', 'Sixteen ', 'Seventeen ', 'Eighteen ', 'Nineteen ',
        ];
        $tens = ['', '', 'Twenty', 'Thirty', 'Forty', 'Fifty', 'Sixty', 'Seventy', 'Eighty', 'Ninety'];

        if ($num === 0) {
            return 'Zero';
        }
        if ($num < 20) {
            return $ones[$num];
        }
        if ($num < 100) {
            return $tens[(int) floor($num / 10)] . ($num % 10 ? ' ' . $ones[$num % 10] : '');
        }
        if ($num < 1000) {
            return $ones[(int) floor($num / 100)] . 'Hundred ' . ($num % 100 ? $this->numberToWords($num % 100) : '');
        }
        if ($num < 100000) {
            return $this->numberToWords((int) floor($num / 1000)) . 'Thousand ' . ($num % 1000 ? $this->numberToWords($num % 1000) : '');
        }

        return (string) $num;
    }
}

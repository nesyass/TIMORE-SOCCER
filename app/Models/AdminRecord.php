<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
class AdminRecord extends Model
{
    protected $table='records';
    public const COVER_SECTIONS = ['schedules', 'tournaments', 'achievements', 'coaches'];
    public const OPEN_REGISTRATION_STATUSES = ['new', 'waiting_payment'];
    public const STUDENT_REGISTRATION_DAYS = 7;
    public const TEAM_REGISTRATION_STATUSES = ['waiting_payment', 'active', 'expired'];
    public const REGISTRATION_STATUSES = ['new', ...self::TEAM_REGISTRATION_STATUSES];

    protected $fillable=['section','title','subtitle','status','amount','date','payload','student_id','billing_month','tournament_id','team_entry_key','kk_key'];
    protected $hidden = ['kk_key'];
    protected $casts=['payload'=>'array','date'=>'date','amount'=>'decimal:2','billing_month'=>'date'];

    public function scheduleHolidays(): HasMany
    {
        return $this->hasMany(AdminScheduleHoliday::class, 'schedule_id');
    }

    public function scheduleGroup(): ?string
    {
        $group = data_get($this->payload, 'group');
        if (is_string($group) && $group !== '') return $group;

        return preg_match('/\bU-?(\d+)\b/i', $this->title ?? '', $matches) ? 'U-'.$matches[1] : null;
    }

    public function achievementGroup(): ?string
    {
        return data_get($this->payload, 'group', data_get($this->payload, 'content.category'));
    }

    public function achievementDescription(): ?string
    {
        return data_get($this->payload, 'content.summary') ?: data_get($this->payload, 'notes');
    }

    public function scheduleFormValues(): array
    {
        $values = [
            'date' => $this->date?->toDateString(),
            'start_time' => data_get($this->payload, 'start_time'),
            'end_time' => data_get($this->payload, 'end_time'),
            'location' => data_get($this->payload, 'location'),
        ];
        if ($values['start_time'] !== null) return $values;

        // Older schedules kept the weekly slot in one text field.
        $days = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'];
        if (!preg_match('/^(\pL+)\s+([0-2]\d[.:][0-5]\d)\s*[-–—]\s*([0-2]\d[.:][0-5]\d)(?:\s+WIT)?(?:\s*·\s*(.+))?$/u', trim($this->subtitle ?? ''), $matches)) {
            return $values;
        }

        $weekday = array_search(ucfirst(strtolower($matches[1])), $days, true);
        if ($weekday === false) return $values;

        $today = Carbon::today('Asia/Jayapura');
        $firstSession = $this->date?->dayOfWeekIso === $weekday + 1
            ? $this->date
            : $today->addDays(($weekday + 8 - $today->dayOfWeekIso) % 7);

        return [
            'date' => $firstSession->toDateString(),
            'start_time' => str_replace('.', ':', $matches[2]),
            'end_time' => str_replace('.', ':', $matches[3]),
            'location' => $matches[4] ?? null,
        ];
    }

    /**
     * Weekly slot for public pages: day name, "15.00–17.00 WIT" and location.
     */
    public function scheduleSlot(): array
    {
        $values = $this->scheduleFormValues();
        $date = $values['date'] ? Carbon::parse($values['date'], 'Asia/Jayapura') : $this->date;
        $start = $values['start_time'] ? str_replace(':', '.', $values['start_time']) : null;
        $end = $values['end_time'] ? str_replace(':', '.', $values['end_time']) : null;

        return [
            'day' => $date?->locale('id')->translatedFormat('l'),
            'weekday' => $date?->dayOfWeekIso,
            'time' => $start && $end ? $start.'–'.$end.' WIT' : null,
            'location' => $values['location'] ?: null,
        ];
    }

    /**
     * Public photo URL. The version changes whenever a new file is uploaded,
     * so browsers never keep showing a replaced photo from their cache.
     */
    public function publicCoverUrl(): ?string
    {
        $path = data_get($this->payload, 'cover');
        if (!is_string($path) || $path === '') return null;

        return route('public.cover', [$this->section, $this->id, 'v' => substr(hash('sha256', $path), 0, 12)]);
    }

    public function scopeUpcomingEvents(Builder $query, string $today): Builder
    {
        return $query->where('status', 'published')->where('date', '>=', $today)
            ->where(fn (Builder $events) => $events->whereNull('payload->content->event_status')
                ->orWhereNotIn('payload->content->event_status', ['cancelled', 'finished']));
    }

    public function student()
    {
        return $this->belongsTo(self::class, 'student_id');
    }

    public function isLinkedPayment(): bool
    {
        return isset($this->payload['registration_id']) || isset($this->payload['dues_id']) || isset($this->payload['team_registration_id']);
    }

    public function receiptReviewStatus(): ?string
    {
        return data_get($this->payload, 'receipt_review')
            ?? ($this->status === 'unpaid' && data_get($this->payload, 'payment_receipt') ? 'pending' : null);
    }

    public function account()
    {
        return $this->hasOne(AdminStudentAccount::class, 'student_id');
    }

    public function studentAgeGroup(): ?string
    {
        $group = data_get($this->payload, 'group');
        if (is_string($group) && preg_match('/^U-?(\d+)$/i', trim($group), $matches)) return 'U-'.$matches[1];

        if (is_string($this->subtitle) && preg_match('/\bU-?(\d+)\b/i', $this->subtitle, $matches)) {
            return 'U-'.$matches[1];
        }

        return null;
    }

    public function matchesAgeGroup(?string $ageGroup): bool
    {
        if (!$ageGroup) {
            return true;
        }

        $group = data_get($this->payload, 'group') ?? data_get($this->payload, 'content.category');
        $haystack = is_string($group) && trim($group) !== '' ? $group : $this->title.' '.$this->subtitle;
        preg_match_all('/\bU-?(\d+)\b/i', $haystack, $matches);

        return in_array($ageGroup, array_map(fn ($age) => 'U-'.$age, $matches[1]), true);
    }

    public static function expireRegistrations(?int $id = null): int
    {
        return self::where('section', 'registrations')->whereIn('status', self::OPEN_REGISTRATION_STATUSES)
            ->when($id !== null, fn ($query) => $query->whereKey($id))
            ->whereNull('payload->verified_at')
            ->where('created_at', '<=', now()->subDays(self::STUDENT_REGISTRATION_DAYS))->update(['status' => 'expired']);
    }

    public function registrationDeadline(): Carbon
    {
        return $this->created_at->copy()->addDays($this->section === 'registrations' ? self::STUDENT_REGISTRATION_DAYS : 1);
    }

    public static function expireTeamRegistrations(?int $tournamentId = null): int
    {
        return self::where('section', 'team-registrations')
            ->when($tournamentId !== null, fn ($query) => $query->where('tournament_id', $tournamentId))
            ->where('status', 'waiting_payment')
            ->where('created_at', '<=', now()->subDay())->update(['status' => 'expired']);
    }

    public function teamEntries()
    {
        return $this->hasMany(self::class, 'tournament_id')->where('section', 'team-registrations');
    }

    public function tournament()
    {
        return $this->belongsTo(self::class, 'tournament_id');
    }

    public function tournamentCategories(): array
    {
        $text = (string) data_get($this->payload, 'content.categories');
        return array_values(array_unique(array_filter(array_map('trim', explode(',', $text)))));
    }

    public function teamEntryKey(string $club, string $team, string $category): string
    {
        $labels = array_map(fn ($value) => Str::lower(Str::squish($value)), [$club, $team, $category]);
        return hash('sha256', json_encode([$this->id, ...$labels], JSON_THROW_ON_ERROR));
    }

    public const EVENT_STATUS_LABELS = [
        'upcoming' => 'Akan Datang',
        'ongoing' => 'Berlangsung',
        'finished' => 'Selesai',
        'cancelled' => 'Dibatalkan',
    ];

    /** Status kegiatan turnamen dari admin; kosong dianggap "Akan datang". */
    public function eventStatus(): string
    {
        $status = data_get($this->payload, 'content.event_status');
        return isset(self::EVENT_STATUS_LABELS[$status]) ? $status : 'upcoming';
    }

    public function eventStatusLabel(): string
    {
        return self::EVENT_STATUS_LABELS[$this->eventStatus()];
    }

    /** Alasan pendaftaran tim tertutup (kosong = terbuka). */
    public function teamRegistrationBlockers(): array
    {
        return array_values(array_filter([
            $this->status !== 'published' ? 'turnamen belum diterbitkan' : null,
            $this->eventStatus() !== 'ongoing' ? 'status kegiatan belum "Berlangsung"' : null,
        ]));
    }

    /** Aturan kolom kategori: pilihan dari admin jika diisi, selain itu isian bebas. */
    public function teamCategoryRules(): array
    {
        $categories = $this->tournamentCategories();
        return $categories !== [] ? ['required', Rule::in($categories)] : ['required', 'string', 'max:40'];
    }

    /**
     * Pendaftaran tim terbuka jika dan hanya jika turnamen terbit dan Status kegiatan = Berlangsung.
     * Akan datang, Selesai, Dibatalkan = tertutup.
     */
    public function canOpenTeamRegistration(): bool
    {
        return $this->teamRegistrationBlockers() === [];
    }

    public function teamRegistrationState(): string
    {
        return $this->canOpenTeamRegistration() ? 'open' : 'closed';
    }
}

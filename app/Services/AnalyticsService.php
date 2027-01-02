<?php

namespace App\Services;

use App\Enums\ApplicationStatus;
use App\Models\Application;
use App\Models\ApplicationStatusHistory;
use App\Models\Opportunity;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Throwable;

/** Platform figures for admins. Every number is counted by the database. */
class AnalyticsService
{
    public const CACHE_KEY = 'admin.analytics';

    private const TTL_SECONDS = 300;

    /** Cleared after the surrounding transaction commits, so old figures are not cached again. */
    public static function forget(): void
    {
        DB::afterCommit(fn () => Cache::forget(self::CACHE_KEY));
    }

    /** Returns null if the figures cannot be read, so the rest of the page still loads. */
    public function summary(): ?array
    {
        try {
            return Cache::remember(self::CACHE_KEY, self::TTL_SECONDS, fn () => $this->compute());
        } catch (Throwable $exception) {
            report($exception);

            return null;
        }
    }

    private function compute(): array
    {
        $byStatus = Application::query()->toBase()
            ->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');
        $stages = [];

        foreach (ApplicationStatus::cases() as $status) {
            $stages[$status->value] = (int) ($byStatus[$status->value] ?? 0);
        }

        $total = array_sum($stages);

        // How many applications ever reached each stage, whatever happened afterwards.
        $reached = ApplicationStatusHistory::query()->toBase()
            ->selectRaw('to_status, count(distinct application_id) as total')->groupBy('to_status')->pluck('total', 'to_status');
        $rate = fn (string $stage) => $total ? round(($reached[$stage] ?? 0) / $total * 100, 1) : 0;

        return [
            'stages' => $stages,
            'totalApplications' => $total,
            'conversion' => [
                'shortlisted' => $rate('shortlisted'),
                'interview' => $rate('interview'),
                'hired' => $rate('hired'),
            ],
            'rolesByType' => $this->openRolesBy('type'),
            'rolesByCity' => $this->openRolesBy('city'),
            'hoursToFirstReview' => $this->hoursToFirstReview(),
            'generatedAt' => now()->format('Y-m-d H:i'),
        ];
    }

    private function openRolesBy(string $column): array
    {
        return Opportunity::query()->active()->toBase()
            ->selectRaw("{$column} as label, count(*) as total")
            ->groupBy($column)->orderByDesc('total')->orderBy($column)->limit(10)->get()
            ->map(fn (object $row) => ['label' => $row->label ?? 'Not stated', 'total' => (int) $row->total])
            ->all();
    }

    /** Time from applying to the employer's first move. Withdrawals are not reviews. */
    private function hoursToFirstReview(): ?float
    {
        $seconds = DB::connection()->getDriverName() === 'sqlite'
            ? '(julianday(h.created_at) - julianday(a.created_at)) * 86400'
            : 'timestampdiff(second, a.created_at, h.created_at)';

        $average = DB::table('application_status_histories as h')
            ->join('applications as a', 'a.id', '=', 'h.application_id')
            ->where('h.from_status', ApplicationStatus::Submitted->value)
            ->where('h.to_status', '!=', ApplicationStatus::Withdrawn->value)
            ->selectRaw("avg({$seconds}) as average")
            ->value('average');

        return $average === null ? null : round($average / 3600, 1);
    }
}

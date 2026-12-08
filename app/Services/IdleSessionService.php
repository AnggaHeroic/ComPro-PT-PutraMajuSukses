<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Sesi admin yang tidak aktif. Service ini sengaja menyentuh session (pengecualian dari aturan Service)
 * karena session memang data yang dikelolanya.
 */
class IdleSessionService
{
    /** Kunci sesi: waktu (detik epoch) permintaan admin terakhir. */
    public const KEY = 'admin_last_activity';

    /** Kunci sesi: peringatan sedang tampil; permintaan biasa tidak lagi menyegarkan KEY. */
    public const WARNING_KEY = 'admin_idle_warning';

    public const IDLE_LOGOUT_ATTRIBUTE = 'idle_logout';

    public function __construct(private ActivityLogService $logService) {}

    public function isExpired(Request $request): bool
    {
        $idle = $this->idleSeconds($request);

        return $idle !== null && $idle >= $this->limit();
    }

    /** Toleransi satu menit untuk selisih jam antara browser dan server. */
    public function reallyIdle(Request $request): bool
    {
        $idle = $this->idleSeconds($request);

        return $idle === null || $idle >= $this->limit() - 60;
    }

    /** Dipanggil tiap permintaan biasa. */
    public function touch(Request $request): void
    {
        if (! $request->session()->get(self::WARNING_KEY)) {
            $request->session()->put(self::KEY, now()->timestamp);
        }
    }

    public function keepAlive(Request $request): void
    {
        $request->session()->forget(self::WARNING_KEY);
        $request->session()->put(self::KEY, now()->timestamp);
    }

    /** Jam server diselaraskan dengan browser agar memuat ulang tidak mengulang hitungan mundur. */
    public function markWarning(Request $request, int $idleSeconds): void
    {
        $request->session()->put(self::KEY, now()->timestamp - max(0, min($this->limit(), $idleSeconds)));
        $request->session()->put(self::WARNING_KEY, true);
    }

    public function expire(Request $request, User $user): void
    {
        $minutes = $this->timeoutMinutes();

        $this->logService->record(ActivityLog::ACTION_TIMEOUT, User::class, $user->getKey(), $user->name, ['minutes' => $minutes], $user);
        $request->attributes->set(self::IDLE_LOGOUT_ATTRIBUTE, true);

        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        $request->session()->flash('status', "Anda keluar otomatis karena tidak aktif selama {$minutes} menit. Silakan masuk kembali.");
    }

    private function timeoutMinutes(): int
    {
        return max(1, (int) config('admin.idle_timeout', 30));
    }

    private function limit(): int
    {
        return $this->timeoutMinutes() * 60;
    }

    private function idleSeconds(Request $request): ?int
    {
        $last = $request->session()->get(self::KEY);

        return $last === null ? null : max(0, now()->timestamp - (int) $last);
    }
}

<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\IdleWarningRequest;
use App\Services\IdleSessionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class SessionActivityController extends Controller
{
    public function __construct(private IdleSessionService $idleSession) {}

    /**
     * Dipanggil berkala oleh dashboard selama admin masih aktif di layar (mengetik, menggulir, dst.)
     * agar sesi tidak dianggap diam walau tidak ada halaman yang dibuka.
     */
    public function keepAlive(Request $request): Response
    {
        $this->idleSession->keepAlive($request);

        return response()->noContent();
    }

    /**
     * Dashboard memberi tahu bahwa peringatan tampil dan sudah berapa detik admin diam. Jam server
     * diselaraskan dengan jam browser, lalu tidak disegarkan lagi oleh permintaan biasa, sehingga
     * pindah halaman atau memuat ulang tidak mengulang hitungan mundur.
     */
    public function idleWarning(IdleWarningRequest $request): Response
    {
        $this->idleSession->markWarning($request, (int) $request->validated('idle'));

        return response()->noContent();
    }

    /**
     * Dipanggil dashboard saat pewaktu di browser menyatakan admin diam. Server memastikan dulu
     * (mis. tab lain mungkin masih aktif); hanya bila benar-benar sudah melewati batas, admin keluar.
     */
    public function idleLogout(Request $request): JsonResponse
    {
        if (! $this->idleSession->reallyIdle($request)) {
            return response()->json(['active' => true]);
        }

        $this->idleSession->expire($request, $request->user());

        return response()->json(['redirect' => route('login')]);
    }
}

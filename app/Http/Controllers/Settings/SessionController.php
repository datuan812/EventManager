<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SessionController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        abort_unless(config('session.driver') === 'database', 501);

        $sessions = DB::table(config('session.table', 'sessions'))
            ->where('user_id', $request->user()->id)
            ->orderByDesc('last_activity')
            ->get(['id', 'ip_address', 'user_agent', 'last_activity'])
            ->map(fn ($session) => [
                'reference' => $this->reference($session->id),
                'ip_address' => $session->ip_address,
                'user_agent' => $session->user_agent,
                'last_activity' => $session->last_activity,
                'current' => hash_equals($request->session()->getId(), $session->id),
            ]);

        return response()->json($sessions);
    }

    public function destroy(Request $request, string $reference): JsonResponse
    {
        abort_unless(config('session.driver') === 'database', 501);
        abort_unless(preg_match('/\\A[a-f0-9]{64}\\z/', $reference) === 1, 404);

        DB::transaction(function () use ($request, $reference): void {
            $sessions = DB::table(config('session.table', 'sessions'))
                ->where('user_id', $request->user()->id)
                ->lockForUpdate()
                ->get(['id']);

            $session = $sessions->first(fn ($session) => hash_equals($this->reference($session->id), $reference));
            abort_unless($session, 404);
            abort_if(hash_equals($request->session()->getId(), $session->id), 422);

            DB::table(config('session.table', 'sessions'))->where('user_id', $request->user()->id)->where('id', $session->id)->delete();
            AuditLog::create([
                'user_id' => $request->user()->id,
                'action' => 'session.revoked',
                'subject_type' => User::class,
                'subject_id' => $request->user()->id,
                'ip_address' => $request->ip(),
            ]);
        });

        return response()->json(['message' => 'Phiên đã được thu hồi.']);
    }

    private function reference(string $sessionId): string
    {
        return hash_hmac('sha256', $sessionId, config('app.key'));
    }
}

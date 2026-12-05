<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if (! $user) {
            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json([
                    'success' => false,
                    'message' => 'กรุณาเข้าสู่ระบบก่อนดำเนินการ',
                ], 401);
            }

            return redirect()->route('login');
        }

        if (! $user->is_active) {
            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json([
                    'success' => false,
                    'message' => 'บัญชีผู้ใช้งานของคุณถูกระงับชั่วคราว กรุณาติดต่อผู้ดูแลระบบ',
                ], 403);
            }

            auth()->logout();

            return redirect()->route('login')->withErrors([
                'email' => 'บัญชีผู้ใช้งานของคุณถูกระงับชั่วคราว กรุณาติดต่อผู้ดูแลระบบ',
            ]);
        }

        if (! in_array($user->role, $roles, true)) {
            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json([
                    'success' => false,
                    'message' => 'คุณไม่มีสิทธิ์เข้าถึงส่วนนี้ (เฉพาะผู้ดูแลระดับที่กำหนดเท่านั้น)',
                ], 403);
            }

            return redirect()->route('admin.dashboard')->with(
                'error',
                'คุณไม่มีสิทธิ์เข้าถึงเมนูนี้ หากต้องการใช้งานกรุณาติดต่อผู้ดูแลระบบ (admin_dev)'
            );
        }

        return $next($request);
    }
}

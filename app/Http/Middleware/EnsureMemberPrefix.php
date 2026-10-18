<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureMemberPrefix
{
    /**
     * Handle an incoming request.
     *
     * Jika user sudah login sebagai member (role customer),
     * pastikan setiap akses halaman publik/umum dialihkan ke prefix /member.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && ($user->isCustomer() || $user->role === 'customer')) {
            // Hanya periksa request GET / HEAD
            if ($request->isMethod('GET') || $request->isMethod('HEAD')) {
                // Jangan sentuh jika sudah diawali /member atau route khusus (owner, admin, webhook, storage, up)
                if (
                    !$request->is('member*') &&
                    !$request->is('owner*') &&
                    !$request->is('admin*') &&
                    !$request->is('storage*') &&
                    !$request->is('webhook*') &&
                    !$request->is('up')
                ) {
                    $queryString = $request->getQueryString() ? '?' . $request->getQueryString() : '';

                    // Jika root '/'
                    if ($request->path() === '/' || $request->is('/')) {
                        return redirect()->to(url('/member') . $queryString);
                    }

                    // Jika search
                    if ($request->is('search*')) {
                        return redirect()->to(url('/member/kos') . $queryString);
                    }

                    // Jika legacy customer routes
                    if ($request->is('customer*')) {
                        if ($request->is('customer/invoice*')) {
                            return redirect()->to(url('/member/invoice') . $queryString);
                        }
                        if ($request->is('customer/kos*')) {
                            return redirect()->to(url('/member/kos') . $queryString);
                        }
                        return redirect()->to(url('/member') . $queryString);
                    }

                    // Halaman publik yang di-mirror ke area member:
                    // kos, kos/{slug}, promo, tentang, kontak, artikel
                    if (
                        $request->is('kos*') ||
                        $request->is('promo*') ||
                        $request->is('tentang*') ||
                        $request->is('kontak*') ||
                        $request->is('artikel*')
                    ) {
                        $targetPath = ltrim($request->path(), '/');
                        return redirect()->to(url('/member/' . $targetPath) . $queryString);
                    }
                }
            }
        }

        return $next($request);
    }
}

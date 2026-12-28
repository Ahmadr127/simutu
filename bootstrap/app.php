<?php

use App\Http\Middleware\CheckRoleAccess;
use App\Http\Middleware\EnsureUserIsActive;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\Request;
use Illuminate\Session\TokenMismatchException;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__ . '/../routes/web.php',
        commands: __DIR__ . '/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->web(append: [
            EnsureUserIsActive::class,
        ]);
        $middleware->alias([
            'check.role' => CheckRoleAccess::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->render(function (Throwable $e, Request $request) {
            // Biarkan validasi form (422), autentikasi (401), dan HttpResponseException memakai alur bawaan Laravel
            if (
                $e instanceof ValidationException
                || $e instanceof AuthenticationException
                || $e instanceof HttpResponseException
            ) {
                return null;
            }

            $makeRef = static fn (string $prefix): string => $prefix . '-' . Str::upper(Str::random(4));

            $safeUserId = static function (): ?int {
                try {
                    $id = auth()->id();
                    return $id !== null ? (int) $id : null;
                } catch (Throwable) {
                    return null;
                }
            };

            $logServerError = static function (string $errorCode, Throwable $ex, Request $req, array $extra = []) use ($safeUserId): void {
                try {
                    Log::error('SIMUTU Exception [' . $errorCode . ']', array_merge([
                        'error_code' => $errorCode,
                        'exception' => get_class($ex),
                        'message' => $ex->getMessage(),
                        'file' => $ex->getFile(),
                        'line' => $ex->getLine(),
                        'user_id' => $safeUserId(),
                        'method' => $req->method(),
                        'url' => $req->fullUrl(),
                    ], $extra));
                } catch (Throwable) {
                    // Jangan gagalkan render halaman error bila logging bermasalah
                }
            };

            $classifyDatabaseException = static function (Throwable $ex) use ($makeRef): array {
                $sqlState = '';
                if ($ex instanceof QueryException) {
                    $sqlState = (string) ($ex->errorInfo[0] ?? $ex->getCode() ?? '');
                    if ($sqlState === '' && $ex->getPrevious() instanceof PDOException) {
                        $prev = $ex->getPrevious();
                        $sqlState = (string) ($prev->errorInfo[0] ?? $prev->getCode() ?? '');
                    }
                } elseif ($ex instanceof PDOException) {
                    $sqlState = (string) ($ex->errorInfo[0] ?? $ex->getCode() ?? '');
                }

                $rawLower = strtolower($ex->getMessage());
                $isConnectionError = str_starts_with($sqlState, '08')
                    || str_contains($rawLower, 'could not connect')
                    || str_contains($rawLower, 'connection refused')
                    || str_contains($rawLower, 'server closed the connection')
                    || str_contains($rawLower, 'no connection could be made')
                    || str_contains($rawLower, 'sqlstate[08');

                if ($isConnectionError) {
                    return [
                        'status' => 503,
                        'error_code' => $makeRef('ERR-DB'),
                        'message' => 'Sistem belum bisa terhubung ke database saat ini. Tunggu beberapa saat lalu coba lagi.',
                        'sqlstate' => $sqlState,
                    ];
                }

                if (in_array($sqlState, ['42703', '42P01'], true)) {
                    return [
                        'status' => 500,
                        'error_code' => $makeRef('ERR-DATA'),
                        'message' => 'Struktur data sistem belum sinkron dengan pembaruan terbaru. Laporkan kode referensi ini ke Tim IT.',
                        'sqlstate' => $sqlState,
                    ];
                }

                if (in_array($sqlState, ['23503', '23505'], true)) {
                    return [
                        'status' => 409,
                        'error_code' => $makeRef('ERR-DATA'),
                        'message' => 'Data gagal diproses karena bentrok dengan data yang sudah ada atau referensi terkait sudah berubah.',
                        'sqlstate' => $sqlState,
                    ];
                }

                return [
                    'status' => 500,
                    'error_code' => $makeRef('ERR-DB'),
                    'message' => 'Terjadi kendala saat membaca atau menyimpan data. Coba lagi sebentar atau laporkan kode ini ke Tim IT.',
                    'sqlstate' => $sqlState,
                ];
            };

            // 1. Token CSRF / Sesi Kedaluwarsa (419)
            if (
                $e instanceof TokenMismatchException
                || ($e instanceof HttpExceptionInterface && $e->getStatusCode() === 419)
            ) {
                $payload = [
                    'message' => 'Sesi login Anda sudah berakhir karena lama tidak aktif. Silakan muat ulang halaman untuk masuk kembali.',
                    'error_code' => 'ERR-AUTH-419',
                ];

                return $request->expectsJson()
                    ? response()->json($payload, 419)
                    : response()->view('errors.419', $payload, 419);
            }

            // 2. Akses Ditolak (403)
            if (
                $e instanceof AuthorizationException
                || $e instanceof AccessDeniedHttpException
                || ($e instanceof HttpExceptionInterface && $e->getStatusCode() === 403)
            ) {
                $payload = [
                    'message' => 'Anda tidak memiliki akses untuk melakukan tindakan ini.',
                    'error_code' => 'ERR-ACC-403',
                ];

                if ($request->expectsJson()) {
                    return response()->json($payload, 403);
                }

                $customMsg = trim((string) $e->getMessage());
                $safeHtmlMessage = ($customMsg !== ''
                    && strlen($customMsg) <= 220
                    && !preg_match('/SQLSTATE|SELECT\s|INSERT\s|UPDATE\s|DELETE\s|stack trace|\\\\|\//i', $customMsg))
                    ? $customMsg
                    : $payload['message'];

                return response()->view('errors.403', [
                    'message' => $safeHtmlMessage,
                    'error_code' => $payload['error_code'],
                ], 403);
            }

            // 3. Data / Halaman Tidak Ditemukan (404)
            if (
                $e instanceof ModelNotFoundException
                || $e instanceof NotFoundHttpException
                || ($e instanceof HttpExceptionInterface && $e->getStatusCode() === 404)
            ) {
                $payload = [
                    'message' => 'Data atau alamat yang diminta tidak ditemukan atau sudah dihapus.',
                    'error_code' => 'ERR-NF-404',
                ];

                return $request->expectsJson()
                    ? response()->json($payload, 404)
                    : response()->view('errors.404', $payload, 404);
            }

            // 4. Batas Permintaan (429) & Layanan Tidak Tersedia (503)
            if ($e instanceof HttpExceptionInterface && $e->getStatusCode() === 429) {
                $payload = [
                    'message' => 'Terlalu banyak permintaan dalam waktu singkat. Tunggu sebentar lalu coba lagi.',
                    'error_code' => 'ERR-RATE-429',
                ];

                return $request->expectsJson()
                    ? response()->json($payload, 429)
                    : response()->view('errors.429', $payload, 429);
            }

            if ($e instanceof HttpExceptionInterface && $e->getStatusCode() === 503) {
                $payload = [
                    'message' => 'Layanan sedang dalam pemeliharaan atau sementara tidak tersedia. Silakan coba beberapa saat lagi.',
                    'error_code' => 'ERR-SVC-503',
                ];

                return $request->expectsJson()
                    ? response()->json($payload, 503)
                    : response()->view('errors.503', $payload, 503);
            }

            // 5. Kesalahan Database (QueryException / PDOException)
            if ($e instanceof QueryException || $e instanceof PDOException) {
                $dbInfo = $classifyDatabaseException($e);
                $logServerError($dbInfo['error_code'], $e, $request, ['sqlstate' => $dbInfo['sqlstate']]);

                $payload = [
                    'message' => $dbInfo['message'],
                    'error_code' => $dbInfo['error_code'],
                ];

                if ($request->expectsJson()) {
                    return response()->json($payload, $dbInfo['status']);
                }

                $viewName = $dbInfo['status'] === 503 ? 'errors.503' : 'errors.500';
                $htmlStatus = $dbInfo['status'] === 503 ? 503 : 500;

                return response()->view($viewName, $payload, $htmlStatus);
            }

            // 6. HttpException 4xx lainnya (mis. 400 / 405)
            if ($e instanceof HttpExceptionInterface && $e->getStatusCode() >= 400 && $e->getStatusCode() < 500) {
                $status = $e->getStatusCode();
                if ($request->expectsJson()) {
                    $rawMsg = trim((string) $e->getMessage());
                    $safeMsg = ($rawMsg !== '' && strlen($rawMsg) <= 220 && !preg_match('/SQLSTATE|stack trace/i', $rawMsg))
                        ? $rawMsg
                        : 'Permintaan tidak dapat diproses. Silakan periksa kembali data Anda.';

                    return response()->json([
                        'message' => $safeMsg,
                        'error_code' => 'ERR-REQ-' . $status,
                    ], $status);
                }

                return null;
            }

            // 7. Kesalahan Server Umum (500 / Throwable lainnya)
            $errorCode = $makeRef('ERR-500');
            $logServerError($errorCode, $e, $request);

            $payload = [
                'message' => 'Terjadi kendala pada server saat memproses permintaan Anda. Coba lagi sebentar atau laporkan kode ini ke Tim IT.',
                'error_code' => $errorCode,
            ];

            if ($request->expectsJson()) {
                return response()->json($payload, 500);
            }

            return response()->view('errors.500', $payload, 500);
        });
    })->create();

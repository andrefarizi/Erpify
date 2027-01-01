<?php

namespace App\Support;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;

/** Layanan hitung Rust di folder engine. Null berarti layanannya belum berjalan. */
final class Engine
{
    public static function get(string $path): ?array
    {
        try {
            return Http::withToken(config('services.engine.token'))->timeout(30)
                ->get(config('services.engine.url')."/$path", ['company_id' => session('company_id'), 'branch_id' => session('branch_id'), 'as_of' => today()->toDateString()])
                ->throw()->json();
        } catch (ConnectionException|RequestException $e) {
            report($e);

            return null;
        }
    }
}

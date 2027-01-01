<?php

namespace App\Http\Controllers\Finance;

use App\Finance\Closing;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ClosingController extends Controller
{
    public function show(Closing $closing): View
    {
        Gate::authorize('books.close');

        return view('pages.finance.closing', ['closing' => $closing, 'steps' => $steps = $closing->steps(), 'left' => $this->left($steps)]);
    }

    public function depreciate(Closing $closing): RedirectResponse
    {
        Gate::authorize('books.close');
        $closing->depreciate();

        return back()->with('ok', 'Penyusutan '.$closing->from->translatedFormat('F Y').' sudah dijurnal.');
    }

    public function close(Closing $closing): RedirectResponse
    {
        Gate::authorize('books.close');
        if ($left = $this->left($closing->steps())) {
            return back()->withErrors(['aturan' => "Masih ada $left langkah yang perlu dibereskan sebelum buku ditutup."]);
        }
        if ($closing->until >= today()) {
            return back()->withErrors(['aturan' => 'Buku '.$closing->from->translatedFormat('F').' baru bisa ditutup setelah bulannya berakhir.']);
        }
        $closing->close();

        return redirect()->route('reports')->with('ok', 'Buku '.$closing->from->translatedFormat('F Y').' sudah ditutup.');
    }

    /** Langkah yang masih harus dikerjakan, tanpa langkah yang baru terbuka setelahnya. */
    private function left(array $steps): int
    {
        return count(array_filter($steps, fn ($s) => in_array($s['state'], ['problem', 'waiting'], true)));
    }
}

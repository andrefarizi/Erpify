<?php

namespace App\Http\Controllers\Documents;

use App\Http\Controllers\Controller;
use App\Support\Modules;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Berkas yang dilampirkan ke dokumen. Disimpan di luar folder publik dan hanya bisa dibuka lewat dokumennya. */
class AttachmentController extends Controller
{
    public function store(Request $request, string $type, int $id): RedirectResponse
    {
        $table = $this->table($type, $id, 'create');
        $file = $request->validate(['berkas' => 'required|file|mimes:pdf,jpg,jpeg,png|max:10240'], [
            'berkas.required' => 'Pilih berkas dulu.', 'berkas.mimes' => 'Berkas harus PDF, JPG, atau PNG.', 'berkas.max' => 'Ukuran berkas paling besar 10 MB.', 'berkas.uploaded' => 'Berkas gagal diunggah. Ukuran paling besar 10 MB.',
        ])['berkas'];
        DB::table('attachments')->insert(['table_name' => $table, 'row_id' => $id, 'name' => mb_substr($file->getClientOriginalName(), 0, 200), 'path' => $file->store('lampiran/'.session('company_id')), 'size' => $file->getSize()]);

        return redirect()->route('documents.show', [$type, $id, 'tab' => 'lampiran'])->with('ok', 'Lampiran ditambahkan.');
    }

    public function show(string $type, int $id, int $file): StreamedResponse
    {
        $found = DB::table('attachments')->where(['table_name' => $this->table($type, $id, 'view'), 'row_id' => $id, 'id' => $file])->first() ?? abort(404);

        return Storage::download($found->path, $found->name);
    }

    private function table(string $type, int $id, string $ability): string
    {
        $doc = Modules::documents()[$type];
        Gate::authorize($doc->ability($ability));
        DB::table($doc->table)->where(['id' => $id, 'branch_id' => session('branch_id')])->when($doc->isRecord, fn ($q) => $q->where('type', $type))->exists() || abort(404);

        return $doc->table;
    }
}

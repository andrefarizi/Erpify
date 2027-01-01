<?php

namespace App\Documents;

use App\Models\User;
use App\Support\Modules;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

/** Kabar untuk satu pengguna: dokumen yang menunggu, keputusan atas dokumennya, barang datang, uang masuk, dan stok menipis. */
final class Notifications
{
    /** Pengaturan di halaman profil: kunci => tulisannya */
    public const KINDS = [
        'menunggu' => 'Dokumen menunggu persetujuan', 'keputusan' => 'Dokumen saya disetujui atau ditolak', 'stok' => 'Stok di bawah minimum', 'barang' => 'Barang datang dari pemasok', 'uang' => 'Faktur dibayar pelanggan',
    ];

    public function __construct(private readonly Inbox $inbox) {}

    /** @return list<object{icon: string, title: string, note: string, url: string, at: string, unread: bool}> terbaru di atas */
    public function latest(User $user): array
    {
        $off = $user->data['notifikasi_mati'] ?? [];
        $rows = [];
        foreach (array_diff(array_keys(self::KINDS), $off) as $kind) {
            array_push($rows, ...$this->$kind($user));
        }
        usort($rows, fn ($a, $b) => $b->at <=> $a->at);
        $read = $user->data['notifikasi_dibaca'] ?? '';

        return array_map(fn ($r) => (object) ((array) $r + ['unread' => $r->at > $read]), array_slice($rows, 0, 30));
    }

    private function menunggu(User $user): array
    {
        return $this->inbox->waiting($user->id)->sortByDesc('created_at')->take(10)->map(fn ($d) => $this->row('inbox', "$d->author mengajukan $d->number", 'Menunggu persetujuan Anda', $d->created_at, route('documents.show', [$d->type, $d->id])))->all();
    }

    private function keputusan(User $user): array
    {
        $tables = collect(Modules::documents())->groupBy(fn ($d) => $d->table, true);

        return DB::table('audit_logs as a')->join('users as u', 'u.id', 'a.user_id')->where('a.user_id', '<>', $user->id)->whereIn('a.table_name', $tables->keys())->where('a.action', 'UPDATE')
            ->whereRaw("(a.new_data->>'created_by')::bigint = ? and a.new_data->>'status' in ('approved', 'rejected') and a.old_data->>'status' = 'submitted'", [$user->id])
            ->where('a.created_at', '>', now()->subDays(30))->orderByDesc('a.id')->limit(10)->get(['a.new_data', 'a.table_name', 'a.row_id', 'a.created_at', 'u.name'])
            ->map(function ($a) use ($tables) {
                $new = json_decode($a->new_data);
                $type = $new->type ?? $tables[$a->table_name]->keys()->first();

                return $this->row($new->status === 'approved' ? 'check' : 'x', "$a->name ".($new->status === 'approved' ? 'menyetujui' : 'menolak')." $new->number", '', $a->created_at, route('documents.show', [$type, $a->row_id]));
            })->all();
    }

    private function stok(): array
    {
        if (Gate::denies('stock.view')) {
            return [];
        }

        return DB::table('products as p')->joinSub(DB::table('stock_movements as m')->join('warehouses as w', 'w.id', 'm.warehouse_id')->where('w.branch_id', session('branch_id'))->groupBy('m.product_id')->selectRaw('m.product_id, sum(m.qty) as qty, max(m.created_at) as at'), 's', 's.product_id', 'p.id')
            ->where('p.is_active', true)->whereColumn('s.qty', '<', 'p.min_stock')->orderBy('s.qty')->limit(5)->get(['p.id', 'p.name', 'p.min_stock', 's.qty', 's.at'])
            ->map(fn ($p) => $this->row('alert-triangle', "$p->name tersisa ".angka($p->qty), 'Di bawah batas minimum '.angka($p->min_stock), $p->at, url("kartu-stok/$p->id")))->all();
    }

    private function barang(): array
    {
        if (Gate::denies('goods_receipts.view')) {
            return [];
        }

        return DB::table('goods_receipts as d')->join('purchase_orders as o', 'o.id', 'd.po_id')->join('partners as p', 'p.id', 'o.vendor_id')->join('warehouses as w', 'w.id', 'd.warehouse_id')
            ->where(['d.branch_id' => session('branch_id'), 'd.status' => 'posted'])->orderByDesc('d.id')->limit(5)->get(['d.id', 'd.number', 'd.created_at', 'p.name', 'w.name as warehouse'])
            ->map(fn ($d) => $this->row('truck-delivery', "Barang dari $d->name sudah diterima", "$d->number di $d->warehouse", $d->created_at, route('documents.show', ['penerimaan', $d->id])))->all();
    }

    private function uang(): array
    {
        if (Gate::denies('keuangan.view')) {
            return [];
        }

        return DB::table('records')->where(['branch_id' => session('branch_id'), 'type' => 'uang-masuk', 'status' => 'posted'])->orderByDesc('id')->limit(5)->get(['id', 'number', 'party', 'amount', 'created_at'])
            ->map(fn ($d) => $this->row('cash', "$d->party membayar $d->number", rupiah($d->amount), $d->created_at, route('documents.show', ['uang-masuk', $d->id])))->all();
    }

    private function row(string $icon, string $title, string $note, string $at, string $url): object
    {
        $when = kapan($at);

        return (object) ['icon' => $icon, 'title' => $title, 'at' => $at, 'url' => $url, 'note' => $note ? "$note, ".lcfirst($when) : $when];
    }
}

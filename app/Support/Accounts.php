<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/** Undangan pengguna dan pembagian peran. Peran disimpan per perusahaan di user_roles. */
final class Accounts
{
    /** @param array{name: string, email: string, data: string} $data */
    public function invite(array $data, string $role, string $branch): int
    {
        $id = DB::table('users')->whereRaw('lower(email) = ?', [mb_strtolower($data['email'])])->value('id');
        if ($id && DB::table('user_roles')->where('user_id', $id)->exists()) {
            throw ValidationException::withMessages(['email' => 'Email ini sudah terdaftar.']);
        }
        // Email yang sudah dipakai di perusahaan lain cukup diberi peran di sini, tanpa mengubah akunnya.
        $id ??= DB::table('users')->insertGetId($data + ['password' => bcrypt(Str::random(40))]);
        $this->assign($id, $role, $branch);
        session()->flash('tautan', $this->link(User::find($id)));

        return $id;
    }

    /** Alamat untuk membuat kata sandi pertama. Berlaku 30 menit, sama seperti lupa kata sandi. */
    public function link(User $user): string
    {
        return route('password.reset', ['token' => Password::createToken($user), 'email' => $user->email]);
    }

    public function assign(int $user, string $role, string $branch): void
    {
        $roleId = DB::table('roles')->where('name', $role)->value('id');
        $canManage = DB::table('role_permissions')->where(['role_id' => $roleId, 'permission_code' => 'users.manage'])->exists();
        if ($user === auth()->id() && ! $canManage) {
            throw ValidationException::withMessages(['peran' => 'Peran Anda sendiri harus tetap bisa mengelola pengguna, supaya tidak terkunci.']);
        }
        DB::table('user_roles')->where('user_id', $user)->delete();
        DB::table('user_roles')->insert(['user_id' => $user, 'role_id' => $roleId, 'branch_id' => $branch === 'Semua cabang' ? null : DB::table('branches')->where('name', $branch)->value('id')]);
    }

    public function copyRole(?string $from, int $to): void
    {
        DB::insert('insert into role_permissions (role_id, permission_code) select ?, p.permission_code from role_permissions p join roles r on r.id = p.role_id where r.name = ?', [$to, $from ?? '']);
    }
}

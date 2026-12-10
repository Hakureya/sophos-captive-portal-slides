<?php
namespace App\Http\Controllers;

use App\Models\User;
use App\Support\Audit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class UserController extends Controller
{
    public function index() { return view('users.index', ['users' => User::orderBy('name')->get()]); }

    public function create() { return view('users.form', ['user' => new User(['role' => 'editor'])]); }

    public function store(Request $r)
    {
        $data = $r->validate([
            'name'     => 'required|string|max:100',
            'email'    => 'required|email|max:150|unique:users,email',
            'role'     => ['required', Rule::in(array_keys(User::ROLES))],
            'password' => ['required', 'confirmed', Password::min(8)],
        ]);
        $u = new User(['name' => $data['name'], 'email' => $data['email'], 'role' => $data['role']]);
        $u->password = Hash::make($data['password']);
        $u->must_change_password = true;
        $u->save();
        Audit::log('admin_tambah', $u->email, 'peran: ' . $u->role);
        return redirect()->route('users.index')->with('ok', 'Akun ditambahkan. Pengguna diminta mengganti password saat login pertama.');
    }

    public function edit(User $user) { return view('users.form', compact('user')); }

    public function update(Request $r, User $user)
    {
        $data = $r->validate([
            'name'     => 'required|string|max:100',
            'email'    => ['required', 'email', 'max:150', Rule::unique('users', 'email')->ignore($user->id)],
            'role'     => ['required', Rule::in(array_keys(User::ROLES))],
            'password' => ['nullable', 'confirmed', Password::min(8)],
        ]);

        if ($user->role === 'admin' && $data['role'] !== 'admin' && User::where('role', 'admin')->count() <= 1) {
            return back()->withInput()->with('err', 'Minimal harus ada satu Admin.');
        }

        $user->name = $data['name'];
        $user->email = $data['email'];
        $user->role = $data['role'];
        if (!empty($data['password'])) {
            $user->password = Hash::make($data['password']);
            $user->must_change_password = $user->id !== $r->user()->id;
        }
        $user->save();
        Audit::log('admin_ubah', $user->email, 'peran: ' . $user->role);
        return redirect()->route('users.index')->with('ok', 'Akun diperbarui.');
    }

    /** Reset password: buat password sementara acak, tampil sekali. */
    public function reset(User $user)
    {
        $temp = Str::password(12, symbols: false);
        $user->password = Hash::make($temp);
        $user->must_change_password = true;
        $user->two_factor_enabled = false;
        $user->two_factor_secret = null;
        $user->two_factor_recovery = null;
        $user->save();
        Audit::log('admin_reset', $user->email);
        return back()->with('ok', "Password {$user->email} direset. Password sementara (tampil sekali): {$temp}");
    }

    public function destroy(Request $r, User $user)
    {
        if ($user->id === $r->user()->id) return back()->with('err', 'Anda tidak bisa menghapus akun yang sedang dipakai.');
        if ($user->role === 'admin' && User::where('role', 'admin')->count() <= 1) return back()->with('err', 'Minimal harus ada satu Admin.');
        $user->delete();
        Audit::log('admin_hapus', $user->email);
        return back()->with('ok', 'Akun dihapus.');
    }
}

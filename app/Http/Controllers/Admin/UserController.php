<?php

namespace App\Http\Controllers\Admin;

use App\Http\Requests\Admin\UserRequest;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class UserController extends ResourceController
{
    protected string $model = User::class;

    protected string $request = UserRequest::class;

    protected string $routeName = 'admin.users';

    protected string $title = 'Pengguna admin';

    protected string $singular = 'Pengguna';

    protected array $searchable = ['name', 'email'];

    protected string $defaultSort = 'name';

    protected string $defaultDirection = 'asc';

    protected function columns(): array
    {
        return [
            ['key' => 'name', 'label' => 'Nama', 'sortable' => true],
            ['key' => 'email', 'label' => 'Email', 'sortable' => true],
            ['key' => 'role', 'label' => 'Peran', 'type' => 'badge', 'sortable' => true],
            ['key' => 'created_at', 'label' => 'Dibuat', 'type' => 'date', 'sortable' => true],
        ];
    }

    protected function filters(): array
    {
        return [
            'role' => [
                'label' => 'Semua peran',
                'options' => User::ROLES,
                'apply' => fn (Builder $query, string $value) => $query->where('role', $value),
            ],
        ];
    }

    protected function row(Model $model): array
    {
        return [
            'name' => $model->name,
            'email' => $model->email,
            'role' => User::ROLES[$model->role] ?? $model->role,
            'created_at' => $model->created_at?->toDateString(),
        ];
    }

    protected function fields(): array
    {
        return [
            ['name' => 'name', 'label' => 'Nama', 'type' => 'text', 'required' => true],
            ['name' => 'email', 'label' => 'Email', 'type' => 'email', 'required' => true],
            ['name' => 'role', 'label' => 'Peran', 'type' => 'select', 'options' => User::ROLES, 'default' => 'admin', 'help' => 'Saat ini hanya peran Admin yang bisa membuka panel.'],
            ['name' => 'password', 'label' => 'Kata sandi', 'type' => 'password', 'help' => 'Minimal 8 karakter. Kosongkan bila tidak diubah.'],
        ];
    }

    protected function cannotDelete(Model $model): ?string
    {
        return $model->is(auth()->user()) ? 'Anda tidak bisa menghapus akun sendiri.' : null;
    }
}

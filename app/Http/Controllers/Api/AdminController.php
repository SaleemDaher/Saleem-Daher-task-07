<?php
namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Traits\ApiResponse;
use Illuminate\Http\Request;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;

class AdminController extends Controller
{
    use ApiResponse;

    public function roles()
    {
        return $this->success(Role::with('permissions')->get());
    }

    public function permissions()
    {
        return $this->success(Permission::all());
    }

    public function updateRolePermissions(Request $request, Role $role)
    {
        if ($role->name === 'admin') {
            return $this->error('?? ???? ????? ?? ??? ??? ?????? ???????', 403);
        }

        $data = $request->validate([
            'permissions' => 'required|array',
            'permissions.*' => 'exists:permissions,name',
        ]);

        $role->syncPermissions($data['permissions']);
        return $this->success($role->load('permissions'), '?? ????? ??????? ????? ?????');
    }

    public function deleteRole(Role $role)
    {
        if ($role->name === 'admin') {
            return $this->error('?? ???? ????? ?? ??? ??? ?????? ???????', 403);
        }

        $role->delete();
        return $this->success(null, '?? ??? ????? ?????');
    }

    public function unrestrictPatient(User $user)
    {
        $user->update(['restricted_until' => null]);
        return $this->success($user, '?? ?? ??????? ?? ?????? ?????');
    }
}

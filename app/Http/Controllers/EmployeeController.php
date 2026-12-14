<?php

namespace App\Http\Controllers;

use App\Models\ApiEmpHcis;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class EmployeeController extends Controller
{
    public function index(Request $request)
    {
        $search = trim((string) $request->query('search'));
        $bu     = (string) $request->query('bu');
        $dept   = (string) $request->query('dept');
        $area   = (string) $request->query('area');

        $query = DB::table('tb_pelanggan')->orderByDesc('id_pelanggan');

        if ($search !== '') {
            // NIK ada di tabel users, bukan di tb_pelanggan
            $nikLoginIds = DB::table('users')->where('employee_no', 'like', "%{$search}%")->pluck('id');
            $query->where(function ($q) use ($search, $nikLoginIds) {
                foreach (['nama_pelanggan', 'username_pelanggan', 'email_pelanggan', 'no_hp_pelanggan'] as $col) {
                    $q->orWhere($col, 'like', "%{$search}%");
                }
                $q->orWhereIn('id_login', $nikLoginIds);
            });
        }
        if ($bu !== '') {
            $query->where('bisnis_unit', $bu);
        }
        if ($dept !== '') {
            $query->where('departemen', $dept);
        }
        if ($area !== '') {
            // Query terpisah (tanpa join) supaya aman dari beda collation antar tabel
            $ids = ApiEmpHcis::where('office_area', $area)->pluck('employee_id')->filter();
            $loginIds = DB::table('users')->whereIn('employee_no', $ids)->pluck('id');
            $query->whereIn('id_login', $loginIds);
        }

        $employees = $query->paginate(20)->withQueryString();

        // Lengkapi NIK dan data HCIS untuk baris di halaman ini saja
        $logins = DB::table('users')->whereIn('id', $employees->pluck('id_login')->filter())->pluck('employee_no', 'id');
        $employees->getCollection()->transform(function ($e) use ($logins) {
            $e->nik = $logins[$e->id_login] ?? null;
            return $e;
        });
        $hcis = ApiEmpHcis::whereIn('employee_id', $employees->pluck('nik')->filter())->get()->keyBy('employee_id');

        $options = fn ($table, $col) => DB::table($table)
            ->whereNotNull($col)->where($col, '!=', '')
            ->distinct()->orderBy($col)->pluck($col);

        return view('employees.index', [
            'employees' => $employees,
            'hcis'      => $hcis,
            'filters'   => compact('search', 'bu', 'dept', 'area'),
            'buList'    => $options('tb_pelanggan', 'bisnis_unit'),
            'deptList'  => $options('tb_pelanggan', 'departemen'),
            'areaList'  => $options('api_emp_hcis', 'office_area'),
        ]);
    }

    public function show($id)
    {
        $employee = DB::table('tb_pelanggan')->where('id_pelanggan', $id)->first();
        abort_if(!$employee, 404, 'Employee not found');

        // Kolom dipilih satu per satu agar hash password tidak ikut terbaca
        $login = DB::table('users')->where('id', $employee->id_login)
            ->select('employee_no', 'last_login_at')->first();

        $nik  = $login->employee_no ?? null;
        $hcis = $nik ? ApiEmpHcis::where('employee_id', $nik)->first() : null;

        $managerIds = array_filter([$hcis->manager_l1_id ?? null, $hcis->manager_l2_id ?? null]);
        $managers = ApiEmpHcis::whereIn('employee_id', $managerIds)->pluck('fullname', 'employee_id');

        // Info akun hanya untuk pemegang akses Setting
        $user = Auth::user();
        $isAdmin = (int) DB::table('tb_access_dash')
            ->where('username_access', $user->username ?? $user->username_pelanggan)
            ->value('settingan') === 1;

        return view('employees.show', compact('employee', 'login', 'nik', 'hcis', 'managers', 'isAdmin'));
    }
}

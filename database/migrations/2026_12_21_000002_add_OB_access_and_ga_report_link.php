<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Hak akses, kartu dashboard, dan ID sumber di GA Report (work_reports) untuk modul Monitoring OB. */
return new class extends Migration
{
    private const AKSES = ['OB_user', 'OB_supervisor', 'OB_superadmin'];

    public function up(): void
    {
        Schema::table('tb_access_dash', fn (Blueprint $t) => $t->boolean('OB_dash')->default(false));

        Schema::table('tb_access_menu', function (Blueprint $t) {
            foreach (self::AKSES as $kolom) {
                $t->boolean($kolom)->default(false);
            }
        });

        // ID sumber: unik, jadi satu pekerjaan OB tidak mungkin menghasilkan dua baris GA Report
        Schema::table('work_reports', fn (Blueprint $t) => $t->unsignedBigInteger('OB_pekerjaan_id')->nullable()->unique());

        DB::table('tb_dashboard_menu')->insert([
            'menu_key'   => 'OB_monitoring',
            'type'       => 'main',
            'field'      => 'OB_dash',
            'title'      => 'Monitoring OB',
            'route_name' => 'OB_monitoring.index',
            'color'      => '#6366f1',
            'icon'       => 'M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4',
            'sort_order' => 31,
            'is_active'  => 1,
        ]);

        $kategori = DB::table('work_report_categories')->where('name', 'like', 'Gama Office%Shampooing%Kristalisasi%')->value('id');
        DB::table('OB_setting')->insert([
            'kunci' => 'ga_category_id', 'nilai' => $kategori, 'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        DB::table('OB_setting')->where('kunci', 'ga_category_id')->delete();
        DB::table('tb_dashboard_menu')->where('menu_key', 'OB_monitoring')->delete();
        Schema::table('work_reports', function (Blueprint $t) {
            $t->dropUnique(['OB_pekerjaan_id']);
            $t->dropColumn('OB_pekerjaan_id');
        });
        Schema::table('tb_access_menu', fn (Blueprint $t) => $t->dropColumn(self::AKSES));
        Schema::table('tb_access_dash', fn (Blueprint $t) => $t->dropColumn('OB_dash'));
    }
};

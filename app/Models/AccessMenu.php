<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AccessMenu extends Model
{
    protected $table = 'tb_access_menu';
    protected $primaryKey = 'id';
    
    protected $fillable = [
        'username',
        'request_idcard',
        'list_idcard',
        'detail_idcard',
        'proses_idcard',
        'stok_idcard',          // ceklis menu Stok ID Card
        'kartu_pinjam_idcard',  // ceklis menu Kartu Pinjam ID Card
        'request_messenger',
        'status_messenger',
        'detail_messenger',
        'akses_messenger_all',
        'akses_messenger_bu',   // admin BU: lihat transaksi se-BU (hanya baca)
        'akses_messenger',
        'proses_messenger',
        'emp_index',
        'emp_show',
        'emp_edit',
        'mailing_list',
        'mailing_input',
        'mailing_edit',
        'mailing_proses',
        'ga_help_proses',
        'ga_help_full_akses',
        'stock_ctl_user',
        'stock_ctl_admin',
        'stock_ctl_superadmin',
        'drms_user',
        'drms_admin',
        'drms_superadmin',
        'drms_voucher_lintas_area', // boleh memberi voucher dari area lain ke request (BU tetap dibatasi)
        'drms_ocr_monitor', // boleh melihat halaman Monitor OCR DRMS
        'work_user',      // tambah
        'work_admin',     // tambah
        'work_target',    // boleh mengisi target tahunan Work Reports
        'work_tiket_lama', // boleh memasukkan tiket helpdesk lama (DONE/CLOSED) ke Work Reports
        'drms_all_bu_access',
        'OB_user',        // Monitoring OB: Laporan Shift & Log
        'OB_supervisor',  // Monitoring OB: Monitor, Laporan Sabtu, Setting Kerjaan
        'OB_superadmin',  // Monitoring OB: data master & akses
        'hsrm_data_ganda', // HSRM: halaman Duplicate Data (cek & hapus data dobel)
        'supplies_grafik', // Supplies: halaman Grafik Laporan
        'supplies_bu_user',  // E-Supplies Bisnis Unit: mengajukan
        'supplies_bu_pusat', // E-Supplies Bisnis Unit: superadmin GA (lihat semua unit, tunjuk superadmin unit)
        'KN_user',        // Kartu Nama: mengajukan
        'KN_admin',       // Kartu Nama: admin BU (BU-nya di KN_akses_bu)
        'KN_superadmin',  // Kartu Nama: semua BU & menunjuk admin
    ];
    
    protected $casts = [
        'request_idcard' => 'boolean',
        'list_idcard' => 'boolean',
        'detail_idcard' => 'boolean',
        'proses_idcard' => 'boolean',
        'stok_idcard' => 'boolean',
        'kartu_pinjam_idcard' => 'boolean',
        'request_messenger' => 'boolean',
        'status_messenger' => 'boolean',
        'detail_messenger' => 'boolean',
        'akses_messenger_all' => 'boolean',
        'akses_messenger_bu' => 'boolean',
        'akses_messenger' => 'boolean',
        'proses_messenger' => 'boolean',
        'emp_index' => 'boolean',
        'emp_show' => 'boolean',
        'emp_edit' => 'boolean',
        'mailing_list' => 'boolean',
        'mailing_input' => 'boolean',
        'mailing_edit' => 'boolean',
        'mailing_proses' => 'boolean',
        'ga_help_proses' => 'boolean',
        'ga_help_full_akses'=> 'boolean',
        'stock_ctl_user' => 'boolean',
        'stock_ctl_admin' => 'boolean',
        'stock_ctl_superadmin' => 'boolean',
        'drms_user'=> 'boolean',
        'drms_admin'=> 'boolean',
        'drms_superadmin'=> 'boolean',
        'drms_voucher_lintas_area' => 'boolean',
        'drms_ocr_monitor' => 'boolean',
        'work_user' => 'boolean',   // tambah
        'work_admin' => 'boolean',  // tambah
        'work_target' => 'boolean', // boleh mengisi target tahunan Work Reports
        'work_tiket_lama' => 'boolean', // boleh memasukkan tiket lama ke Work Reports
        'is_superadmin' => 'boolean',
        'kompres_access' => 'boolean',
        'OB_user' => 'boolean',
        'OB_supervisor' => 'boolean',
        'OB_superadmin' => 'boolean',
        'hsrm_data_ganda' => 'boolean',
        'supplies_grafik' => 'boolean',
        'supplies_bu_user' => 'boolean',
        'supplies_bu_pusat' => 'boolean',
        'KN_user' => 'boolean',
        'KN_admin' => 'boolean',
        'KN_superadmin' => 'boolean',
    ];
}
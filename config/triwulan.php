<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Sumber Data Sasaran Strategis (SS) & Sasaran Kinerja (SK)
    |--------------------------------------------------------------------------
    | Nilai default 'excel' membaca master data dari tabel risk_objectives
    | yang disinkronkan oleh RiskMasterExcel2026Seeder.
    | Saat API sistem Triwulan siap, ubah TRIWULAN_OBJECTIVE_DRIVER=api dan
    | daftarkan implementasi TriwulanApiObjectiveProvider di AppServiceProvider.
    */
    'driver' => env('TRIWULAN_OBJECTIVE_DRIVER', 'excel'),

    'api_base_url' => env('TRIWULAN_API_BASE_URL', ''),

    'api_token' => env('TRIWULAN_API_TOKEN', ''),

    'timeout' => (int) env('TRIWULAN_API_TIMEOUT', 10),
];

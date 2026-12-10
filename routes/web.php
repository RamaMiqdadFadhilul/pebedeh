<?php

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\MasterBarangController;
use App\Http\Controllers\MasterMarginPenjualanController;
use App\Http\Controllers\MasterRoleController;
use App\Http\Controllers\MasterSatuanController;
use App\Http\Controllers\MasterUserController;
use App\Http\Controllers\MasterVendorController;
use App\Http\Controllers\TransaksiPenerimaanController;
use App\Http\Controllers\TransaksiPengadaanController;
use App\Http\Controllers\TransaksiPenjualanController;
use App\Http\Controllers\TransaksiReturController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\KartuStokController;
use App\Http\Controllers\LaporanController;

// Dashboard (Single Admin Dashboard tanpa login / RBAC)
Route::get('/', [DashboardController::class, 'index']);
Route::get('/dashboard', [DashboardController::class, 'index']);

// Master Data (6 Tabel)
Route::prefix('master')->group(function () {
    Route::get('/role', [MasterRoleController::class, 'index']);
    Route::post('/role', [MasterRoleController::class, 'store']);
    Route::put('/role/{id}', [MasterRoleController::class, 'update']);
    Route::delete('/role/{id}', [MasterRoleController::class, 'destroy']);

    Route::get('/user', [MasterUserController::class, 'index']);
    Route::post('/user', [MasterUserController::class, 'store']);
    Route::put('/user/{id}', [MasterUserController::class, 'update']);
    Route::delete('/user/{id}', [MasterUserController::class, 'destroy']);

    Route::get('/satuan', [MasterSatuanController::class, 'index']);
    Route::post('/satuan', [MasterSatuanController::class, 'store']);
    Route::put('/satuan/{id}', [MasterSatuanController::class, 'update']);
    Route::patch('/satuan/{id}/status', [MasterSatuanController::class, 'toggleStatus']);
    Route::delete('/satuan/{id}', [MasterSatuanController::class, 'destroy']);

    Route::get('/vendor', [MasterVendorController::class, 'index']);
    Route::post('/vendor', [MasterVendorController::class, 'store']);
    Route::put('/vendor/{id}', [MasterVendorController::class, 'update']);
    Route::patch('/vendor/{id}/status', [MasterVendorController::class, 'toggleStatus']);
    Route::delete('/vendor/{id}', [MasterVendorController::class, 'destroy']);

    Route::get('/barang', [MasterBarangController::class, 'index']);
    Route::post('/barang', [MasterBarangController::class, 'store']);
    Route::put('/barang/{id}', [MasterBarangController::class, 'update']);
    Route::patch('/barang/{id}/status', [MasterBarangController::class, 'toggleStatus']);
    Route::delete('/barang/{id}', [MasterBarangController::class, 'destroy']);

    Route::get('/margin-penjualan', [MasterMarginPenjualanController::class, 'index']);
    Route::post('/margin-penjualan', [MasterMarginPenjualanController::class, 'store']);
    Route::put('/margin-penjualan/{id}', [MasterMarginPenjualanController::class, 'update']);
    Route::patch('/margin-penjualan/{id}/status', [MasterMarginPenjualanController::class, 'toggleStatus']);
    Route::delete('/margin-penjualan/{id}', [MasterMarginPenjualanController::class, 'destroy']);
});

// Transaksi (Pengadaan, Penerimaan, Penjualan, Retur)
Route::prefix('transaksi')->group(function () {
    Route::get('/pengadaan', [TransaksiPengadaanController::class, 'index']);
    Route::post('/pengadaan', [TransaksiPengadaanController::class, 'store']);

    Route::get('/penerimaan', [TransaksiPenerimaanController::class, 'index']);
    Route::post('/penerimaan', [TransaksiPenerimaanController::class, 'store']);

    Route::get('/penjualan', [TransaksiPenjualanController::class, 'index']);
    Route::post('/penjualan', [TransaksiPenjualanController::class, 'store']);

    Route::get('/retur', [TransaksiReturController::class, 'index']);
    Route::post('/retur', [TransaksiReturController::class, 'store']);
});


Route::get('/persediaan/kartu-stok', [KartuStokController::class, 'index']);
Route::get('/laporan', [LaporanController::class, 'index']);
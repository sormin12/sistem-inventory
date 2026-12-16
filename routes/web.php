<?php

use App\Http\Controllers\CategoryController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ItemController;
use App\Http\Controllers\LocationController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\SupplierController;
use App\Http\Controllers\UnitController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\WarehouseController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/dashboard', DashboardController::class)
    ->middleware(['auth', 'active', 'verified'])
    ->name('dashboard');

Route::middleware(['auth', 'active'])->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    // Master Data: Kategori Barang
    Route::get('/categories', [CategoryController::class, 'index'])
        ->middleware('permission:categories.view')
        ->name('categories.index');
    Route::get('/categories/create', [CategoryController::class, 'create'])
        ->middleware('permission:categories.create')
        ->name('categories.create');
    Route::post('/categories', [CategoryController::class, 'store'])
        ->middleware('permission:categories.create')
        ->name('categories.store');
    Route::get('/categories/{category}/edit', [CategoryController::class, 'edit'])
        ->middleware('permission:categories.update')
        ->name('categories.edit');
    Route::put('/categories/{category}', [CategoryController::class, 'update'])
        ->middleware('permission:categories.update')
        ->name('categories.update');
    Route::patch('/categories/{category}/toggle-status', [CategoryController::class, 'toggleStatus'])
        ->middleware('permission:categories.update')
        ->name('categories.toggle-status');
    Route::delete('/categories/{category}', [CategoryController::class, 'destroy'])
        ->middleware('permission:categories.delete')
        ->name('categories.destroy');

    // Master Data: Satuan Barang
    Route::get('/units', [UnitController::class, 'index'])
        ->middleware('permission:units.view')
        ->name('units.index');
    Route::get('/units/create', [UnitController::class, 'create'])
        ->middleware('permission:units.create')
        ->name('units.create');
    Route::post('/units', [UnitController::class, 'store'])
        ->middleware('permission:units.create')
        ->name('units.store');
    Route::get('/units/{unit}/edit', [UnitController::class, 'edit'])
        ->middleware('permission:units.update')
        ->name('units.edit');
    Route::put('/units/{unit}', [UnitController::class, 'update'])
        ->middleware('permission:units.update')
        ->name('units.update');
    Route::patch('/units/{unit}/toggle-status', [UnitController::class, 'toggleStatus'])
        ->middleware('permission:units.update')
        ->name('units.toggle-status');
    Route::delete('/units/{unit}', [UnitController::class, 'destroy'])
        ->middleware('permission:units.delete')
        ->name('units.destroy');

    // Master Data: Gudang
    Route::get('/warehouses', [WarehouseController::class, 'index'])
        ->middleware('permission:warehouses.view')
        ->name('warehouses.index');
    Route::get('/warehouses/create', [WarehouseController::class, 'create'])
        ->middleware('permission:warehouses.create')
        ->name('warehouses.create');
    Route::post('/warehouses', [WarehouseController::class, 'store'])
        ->middleware('permission:warehouses.create')
        ->name('warehouses.store');
    Route::get('/warehouses/{warehouse}', [WarehouseController::class, 'show'])
        ->middleware('permission:warehouses.view')
        ->name('warehouses.show');
    Route::get('/warehouses/{warehouse}/edit', [WarehouseController::class, 'edit'])
        ->middleware('permission:warehouses.update')
        ->name('warehouses.edit');
    Route::put('/warehouses/{warehouse}', [WarehouseController::class, 'update'])
        ->middleware('permission:warehouses.update')
        ->name('warehouses.update');
    Route::patch('/warehouses/{warehouse}/toggle-status', [WarehouseController::class, 'toggleStatus'])
        ->middleware('permission:warehouses.update')
        ->name('warehouses.toggle-status');
    Route::delete('/warehouses/{warehouse}', [WarehouseController::class, 'destroy'])
        ->middleware('permission:warehouses.delete')
        ->name('warehouses.destroy');

    // Master Data: Lokasi / Rak / Bin
    Route::get('/locations', [LocationController::class, 'index'])
        ->middleware('permission:locations.view')
        ->name('locations.index');
    Route::get('/locations/create', [LocationController::class, 'create'])
        ->middleware('permission:locations.create')
        ->name('locations.create');
    Route::post('/locations', [LocationController::class, 'store'])
        ->middleware('permission:locations.create')
        ->name('locations.store');
    Route::get('/locations/{location}', [LocationController::class, 'show'])
        ->middleware('permission:locations.view')
        ->name('locations.show');
    Route::get('/locations/{location}/edit', [LocationController::class, 'edit'])
        ->middleware('permission:locations.update')
        ->name('locations.edit');
    Route::put('/locations/{location}', [LocationController::class, 'update'])
        ->middleware('permission:locations.update')
        ->name('locations.update');
    Route::patch('/locations/{location}/toggle-status', [LocationController::class, 'toggleStatus'])
        ->middleware('permission:locations.update')
        ->name('locations.toggle-status');
    Route::delete('/locations/{location}', [LocationController::class, 'destroy'])
        ->middleware('permission:locations.delete')
        ->name('locations.destroy');

    // Master Data: Supplier
    Route::get('/suppliers', [SupplierController::class, 'index'])
        ->middleware('permission:suppliers.view')
        ->name('suppliers.index');
    Route::get('/suppliers/create', [SupplierController::class, 'create'])
        ->middleware('permission:suppliers.create')
        ->name('suppliers.create');
    Route::post('/suppliers', [SupplierController::class, 'store'])
        ->middleware('permission:suppliers.create')
        ->name('suppliers.store');
    Route::get('/suppliers/{supplier}', [SupplierController::class, 'show'])
        ->middleware('permission:suppliers.view')
        ->name('suppliers.show');
    Route::get('/suppliers/{supplier}/edit', [SupplierController::class, 'edit'])
        ->middleware('permission:suppliers.update')
        ->name('suppliers.edit');
    Route::put('/suppliers/{supplier}', [SupplierController::class, 'update'])
        ->middleware('permission:suppliers.update')
        ->name('suppliers.update');
    Route::patch('/suppliers/{supplier}/toggle-status', [SupplierController::class, 'toggleStatus'])
        ->middleware('permission:suppliers.update')
        ->name('suppliers.toggle-status');
    Route::delete('/suppliers/{supplier}', [SupplierController::class, 'destroy'])
        ->middleware('permission:suppliers.delete')
        ->name('suppliers.destroy');

    // Master Data: Data Barang
    Route::get('/items', [ItemController::class, 'index'])
        ->middleware('permission:items.view')
        ->name('items.index');
    Route::get('/items/create', [ItemController::class, 'create'])
        ->middleware('permission:items.create')
        ->name('items.create');
    Route::post('/items', [ItemController::class, 'store'])
        ->middleware('permission:items.create')
        ->name('items.store');
    Route::get('/items/{item}', [ItemController::class, 'show'])
        ->middleware('permission:items.view')
        ->name('items.show');
    Route::get('/items/{item}/edit', [ItemController::class, 'edit'])
        ->middleware('permission:items.update')
        ->name('items.edit');
    Route::put('/items/{item}', [ItemController::class, 'update'])
        ->middleware('permission:items.update')
        ->name('items.update');
    Route::patch('/items/{item}/toggle-status', [ItemController::class, 'toggleStatus'])
        ->middleware('permission:items.update')
        ->name('items.toggle-status');
    Route::delete('/items/{item}', [ItemController::class, 'destroy'])
        ->middleware('permission:items.delete')
        ->name('items.destroy');
});

Route::middleware(['auth', 'active', 'role:Super Admin'])->group(function () {
    Route::resource('users', UserController::class)->except(['show']);
    Route::patch('/users/{user}/toggle-status', [UserController::class, 'toggleStatus'])->name('users.toggle-status');

    Route::get('/roles', [RoleController::class, 'index'])->name('roles.index');
    Route::get('/roles/{role}/edit', [RoleController::class, 'edit'])->name('roles.edit');
    Route::put('/roles/{role}', [RoleController::class, 'update'])->name('roles.update');
});

require __DIR__.'/auth.php';

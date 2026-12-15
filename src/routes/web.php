<?php

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\RegisteredUserController;
use App\Http\Controllers\CommentController;
use App\Http\Controllers\ItemController;
use App\Http\Controllers\LikeController;
use App\Http\Controllers\PurchaseController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::pattern('item', '[0-9]+');
Route::get('/', [ItemController::class, 'index'])->name('items.index');
Route::get('/item/{item}', [ItemController::class, 'show'])->name('items.show');

Route::middleware('guest')->group(function () {
    Route::get('/register', [RegisteredUserController::class, 'create'])->name('register');
    Route::post('/register', [RegisteredUserController::class, 'store']);
    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store']);
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');

    Route::get('/sell', [ItemController::class, 'create'])->name('items.create');
    Route::post('/sell', [ItemController::class, 'store'])->name('items.store');
    Route::post('/items/{item}/like', [LikeController::class, 'toggle'])->name('items.like.toggle');
    Route::post('/items/{item}/comments', [CommentController::class, 'store'])->name('items.comments.store');
    Route::post('/item/{item}/comment', [CommentController::class, 'store']);

    Route::get('/purchase/{item}', [PurchaseController::class, 'show'])->name('purchases.show');
    Route::post('/purchase/{item}', [PurchaseController::class, 'store'])->name('purchases.store');
    Route::post('/purchase/{item}/payment', [PurchaseController::class, 'updatePayment'])->name('purchases.payment.update');
    Route::post('/purchases/{item}/payment', [PurchaseController::class, 'updatePayment'])->name('purchases.update-payment');
    Route::get('/purchase/address/{item}', [PurchaseController::class, 'editAddress'])->name('purchases.address.edit');
    Route::post('/purchase/address/{item}', [PurchaseController::class, 'updateAddress'])->name('purchases.address.store');
    Route::post('/purchases/{item}/create-session', [PurchaseController::class, 'createSession'])->name('purchases.create-session');
    Route::get('/purchases/{item}/success', [PurchaseController::class, 'success'])->name('purchases.success');

    Route::get('/mypage', [UserController::class, 'show'])->name('users.show');
    Route::get('/mypage/profile', [UserController::class, 'edit'])->name('users.edit');
    Route::put('/mypage/profile', [UserController::class, 'update'])->name('users.update');
});

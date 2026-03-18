<?php

use Illuminate\Support\Facades\Route;

// ── Kiosk (totem de autoatendimento) ────────────────────────────────────────
Route::get('/kiosk', fn () => view('kiosk.index'));

// ── KDS (Cozinha) ────────────────────────────────────────────────────────────
Route::get('/kds', fn () => view('kds.index'));

// ── Painel de chamadas (TV pública) ─────────────────────────────────────────
Route::get('/display', fn () => view('display.index'));

// ── Admin (SPA — todas as sub-rotas servem o mesmo index) ───────────────────
Route::get('/admin/{any?}', fn () => view('admin.index'))->where('any', '.*');

// ── Master Admin (SPA) ──────────────────────────────────────────────────────
Route::get('/master/{any?}', fn () => view('master.index'))->where('any', '.*');

// ── Home ─────────────────────────────────────────────────────────────────────
Route::get('/', fn () => view('landing.index'));

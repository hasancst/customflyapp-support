<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Admin\AdminController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\PublicController;

// Authentication Routes
Route::get('/mlebu', [LoginController::class, 'showLoginForm'])->name('login');
Route::post('/mlebu', [LoginController::class, 'login']);
Route::post('/keluar', [LoginController::class, 'logout'])->name('logout');

// Public Routes
Route::get('/', [PublicController::class, 'index']);
Route::get('/blog', [PublicController::class, 'berita']);
Route::get('/blog/kategori', function() { return redirect('/blog'); });
Route::get('/blog/kategori/{slug}', [PublicController::class, 'kategoriBerita']);
Route::get('/kategori-blog', function() { return redirect('/blog'); });
Route::get('/kategori-blog/{slug}', [PublicController::class, 'kategoriBerita']);
Route::get('/blog/{kategori}/{slug}', [PublicController::class, 'detailBerita']);
Route::get('/blog/{slug}', [PublicController::class, 'detailBeritaSingle']);

// Legacy /berita redirects to /blog
Route::get('/berita', function() { return redirect('/blog', 301); });
Route::get('/berita/kategori', function() { return redirect('/blog', 301); });
Route::get('/berita/kategori/{slug}', function($slug) { return redirect('/blog/kategori/'.$slug, 301); });
Route::get('/kategori-berita', function() { return redirect('/blog', 301); });
Route::get('/kategori-berita/{slug}', function($slug) { return redirect('/blog/kategori/'.$slug, 301); });
Route::get('/kategori-politik/{slug}', function($slug) { return redirect('/blog/kategori/'.$slug, 301); });
Route::get('/berita/kategori-berita/{slug}', function($slug) { return redirect('/blog/kategori/'.$slug, 301); });
Route::get('/politik', function() { return redirect('/blog/kategori/politik', 301); });
Route::get('/berita/{kategori}/{slug}', function($kategori, $slug) { return redirect('/blog/'.$kategori.'/'.$slug, 301); });
Route::get('/berita/{slug}', function($slug) { return redirect('/blog/'.$slug, 301); });
Route::get('/tag/{slug}', [PublicController::class, 'tagBerita']);
Route::get('/artikel', [PublicController::class, 'artikel']);
Route::get('/artikel/kategori/{slug}', [PublicController::class, 'kategoriArtikel']);
Route::get('/artikel/{slug}', [PublicController::class, 'detailArtikel']);
Route::get('/video', [PublicController::class, 'video']);
Route::get('/video/{slug}', [PublicController::class, 'detailVideo']);
Route::get('/portofolio', [PublicController::class, 'portofolio']);
Route::get('/kontak', [PublicController::class, 'kontak']);
Route::post('/kontak', [PublicController::class, 'kirimKontak']);
Route::get('/contact', [PublicController::class, 'kontak']);
Route::post('/contact', [PublicController::class, 'kirimKontak']);
Route::get('/tentang-kami', [PublicController::class, 'tentang']);
Route::get('/about-us', [PublicController::class, 'tentang']);
Route::get('/about', [PublicController::class, 'tentang']);
Route::get('/redaksi', [PublicController::class, 'redaksi']);
Route::get('/kebijakan', [PublicController::class, 'kebijakan']);
Route::get('/privacy-policy', [PublicController::class, 'kebijakan']);
Route::get('/syarat', [PublicController::class, 'syarat']);
Route::get('/terms-agreement', [PublicController::class, 'syarat']);
Route::get('/terms-of-service', [PublicController::class, 'syarat']);

Route::prefix('admin')->middleware('auth')->group(function () {
    Route::get('/', [AdminController::class, 'dashboard']);
    
    // Modul
    Route::middleware('cek_izin:kelola-modul')->group(function () {
        Route::get('/modul', [AdminController::class, 'indeksModul']);
        Route::post('/modul/pasang', [AdminController::class, 'pasangModul']);
        Route::post('/modul/aktifkan', [AdminController::class, 'aktifkanModul']);
        Route::post('/modul/nonaktifkan', [AdminController::class, 'nonaktifkanModul']);
        Route::post('/modul/copot', [AdminController::class, 'copotModul']);
        Route::post('/modul/unggah', [AdminController::class, 'unggahModul']);
    });

    // Tema
    Route::middleware('cek_izin:kelola-tema')->group(function () {
        Route::get('/tema', [AdminController::class, 'indeksTema']);
        Route::post('/tema/aktifkan', [AdminController::class, 'aktifkanTema']);
        Route::post('/tema/perbarui', [AdminController::class, 'perbaruiTema']);
    });

    // Pengaturan
    Route::middleware('cek_izin:kelola-pengaturan')->group(function () {
        Route::get('/pengaturan', [AdminController::class, 'indeksPengaturan']);
        Route::post('/pengaturan', [AdminController::class, 'simpanPengaturan']);
        Route::post('/pengaturan/test-gemini', [AdminController::class, 'testGemini']);
        Route::post('/pengaturan/9router-models', [AdminController::class, 'fetch9RouterModels']);
        Route::post('/pengaturan/test-email', [AdminController::class, 'testEmail']);
        Route::post('/media/unggah', [AdminController::class, 'unggahMedia'])->name('admin.media.unggah');
        
        // Backup routes
        Route::post('/backup/buat', [AdminController::class, 'buatBackup']);
        Route::get('/backup/daftar', [AdminController::class, 'daftarBackup']);
        Route::get('/backup/unduh/{file}', [AdminController::class, 'unduhBackup']);
        Route::post('/backup/hapus', [AdminController::class, 'hapusBackup']);
        Route::post('/backup/restore', [AdminController::class, 'restoreBackup']);
    });

    // Client Management
    Route::prefix('client')->group(function () {
        Route::get('/', [App\Http\Controllers\ClientController::class, 'index']);
        Route::get('/tambah', [App\Http\Controllers\ClientController::class, 'create']);
        Route::post('/simpan', [App\Http\Controllers\ClientController::class, 'store']);
        Route::get('/edit/{id}', [App\Http\Controllers\ClientController::class, 'edit']);
        Route::post('/update/{id}', [App\Http\Controllers\ClientController::class, 'update']);
        Route::post('/hapus/{id}', [App\Http\Controllers\ClientController::class, 'destroy']);
        Route::post('/{id}/extend-trial', [App\Http\Controllers\ClientController::class, 'extendTrial']);
    });
});

// SEO Sitemap
Route::get('/sitemap.xml', function () {
    $urls = [
        ['loc' => url('/'), 'changefreq' => 'daily', 'priority' => '1.0'],
        ['loc' => url('/about-us'), 'changefreq' => 'monthly', 'priority' => '0.8'],
        ['loc' => url('/portofolio'), 'changefreq' => 'weekly', 'priority' => '0.8'],
        ['loc' => url('/blog'), 'changefreq' => 'daily', 'priority' => '0.8'],
        ['loc' => url('/contact'), 'changefreq' => 'monthly', 'priority' => '0.7'],
        ['loc' => url('/privacy-policy'), 'changefreq' => 'yearly', 'priority' => '0.4'],
        ['loc' => url('/terms-agreement'), 'changefreq' => 'yearly', 'priority' => '0.4'],
    ];

    try {
        $posts = Illuminate\Support\Facades\DB::table('berita')
            ->where('status', 'publish')
            ->orderByDesc('updated_at')
            ->limit(200)
            ->get(['slug', 'kategori', 'updated_at', 'created_at']);

        foreach ($posts as $post) {
            $lastmod = $post->updated_at ?? $post->created_at ?? null;
            $urls[] = [
                'loc' => url('/berita/' . ($post->kategori ?: 'blog') . '/' . $post->slug),
                'lastmod' => $lastmod ? date('Y-m-d', strtotime($lastmod)) : null,
                'changefreq' => 'weekly',
                'priority' => '0.7',
            ];
        }
    } catch (\Throwable $e) {
        // Fallback to static core URLs if table unavailable
    }

    $xml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
    $xml .= '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
    foreach ($urls as $u) {
        $xml .= "  <url>\n";
        $xml .= '    <loc>' . e($u['loc']) . "</loc>\n";
        if (!empty($u['lastmod'])) {
            $xml .= '    <lastmod>' . e($u['lastmod']) . "</lastmod>\n";
        }
        $xml .= '    <changefreq>' . e($u['changefreq']) . "</changefreq>\n";
        $xml .= '    <priority>' . e($u['priority']) . "</priority>\n";
        $xml .= "  </url>\n";
    }
    $xml .= '</urlset>';

    return response($xml, 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
});

<?php

use App\Http\Controllers\Admin\BarangJasaController;
use App\Http\Controllers\Admin\CustomerController;
use App\Http\Controllers\Admin\GaleriController;
use App\Http\Controllers\Admin\InvoiceController;
use App\Http\Controllers\Admin\KategoriController;
use App\Http\Controllers\Admin\LeadController;
use App\Http\Controllers\Admin\PengaturanWhatsAppController;
use App\Http\Controllers\Admin\PetugasController;
use App\Http\Controllers\Admin\PoController;
use App\Http\Controllers\Admin\QuotationController;
use App\Http\Controllers\Admin\StokController;
use App\Http\Controllers\Admin\SuratJalanController;
use App\Http\Controllers\Admin\WorkOrderController;
use App\Http\Controllers\AkunController;
use App\Http\Controllers\KatalogController;
use App\Http\Controllers\LoginController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\PdfController;
use App\Http\Controllers\RfqController;
use App\Http\Controllers\StaffDashboardController;
use App\Http\Controllers\TechnicianWorkOrderController;
use Illuminate\Support\Facades\Route;

Route::controller(PageController::class)->group(function (): void {
    Route::get('/', 'home')->name('home');
    Route::get('/tentang-kami', 'about')->name('about');
    Route::get('/layanan', 'services')->name('services');
    Route::get('/galeri', 'gallery')->name('gallery');
    Route::get('/kontak', 'contact')->name('contact');
    Route::post('/kontak', 'submitContact')->middleware('throttle:5,1,kontak')->name('contact.submit');
    Route::get('/robots.txt', 'robots')->name('robots');
});

Route::controller(KatalogController::class)->group(function (): void {
    Route::get('/katalog', 'index')->name('katalog.index');
    Route::get('/katalog/produk/{barangJasa}', 'show')->name('katalog.produk');
    Route::get('/katalog/{kategori:slug}', 'kategori')->name('katalog.kategori');
    Route::get('/sitemap.xml', 'sitemap')->name('sitemap');
});

Route::controller(RfqController::class)->prefix('rfq')->name('rfq.')->group(function (): void {
    Route::get('/', 'index')->name('index');
    Route::post('/', 'store')->middleware('throttle:8,1')->name('store');
    Route::get('/terkirim', 'terkirim')->name('terkirim');
    Route::post('/item/{barangJasa}', 'add')->name('add');
    Route::patch('/item/{barangJasa}', 'update')->name('update');
    Route::delete('/item/{barangJasa}', 'remove')->name('remove');
});

Route::controller(LoginController::class)->group(function (): void {
    Route::get('/login', 'create')->name('login');
    Route::post('/login', 'login')->middleware('throttle:20,1,login')->name('login.attempt');
    Route::post('/logout', 'logout')->middleware('auth')->name('logout');
});

Route::controller(AkunController::class)->middleware(['auth', 'role:admin_sales,teknisi,pimpinan'])->prefix('akun')->name('akun.')->group(function (): void {
    Route::get('/', 'show')->name('show');
    Route::put('/', 'update')->name('update');
    Route::put('/password', 'updatePassword')->middleware('throttle:5,1,password')->name('password');
});

Route::middleware(['auth', 'role:admin_sales'])->prefix('admin')->name('admin.')->group(function (): void {
    Route::get('/dashboard', [StaffDashboardController::class, 'admin'])->name('dashboard');

    Route::get('/leads', [LeadController::class, 'index'])->name('leads.index');
    Route::get('/leads/{lead}', [LeadController::class, 'show'])->name('leads.show');
    Route::patch('/leads/{lead}', [LeadController::class, 'update'])->name('leads.update');
    Route::get('/leads/{lead}/foto-tangki/{berkas}', [LeadController::class, 'fotoTangki'])
        ->where('berkas', '[A-Za-z0-9]{40}\.webp')
        ->name('leads.foto-tangki');

    Route::get('/kategori', [KategoriController::class, 'index'])->name('kategori.index');
    Route::get('/kategori/create', [KategoriController::class, 'create'])->name('kategori.create');
    Route::post('/kategori', [KategoriController::class, 'store'])->name('kategori.store');
    Route::get('/kategori/{kategori}/edit', [KategoriController::class, 'edit'])->name('kategori.edit');
    Route::put('/kategori/{kategori}', [KategoriController::class, 'update'])->name('kategori.update');
    Route::delete('/kategori/{kategori}', [KategoriController::class, 'destroy'])->name('kategori.destroy');

    Route::get('/produk', [BarangJasaController::class, 'index'])->name('produk.index');
    Route::get('/produk/create', [BarangJasaController::class, 'create'])->name('produk.create');
    Route::post('/produk', [BarangJasaController::class, 'store'])->name('produk.store');
    Route::get('/produk/{barangJasa:idbarangjasa}/edit', [BarangJasaController::class, 'edit'])->name('produk.edit');
    Route::put('/produk/{barangJasa:idbarangjasa}', [BarangJasaController::class, 'update'])->name('produk.update');
    Route::patch('/produk/{barangJasa:idbarangjasa}/status', [BarangJasaController::class, 'toggleStatus'])->name('produk.status');
    Route::delete('/produk/{barangJasa:idbarangjasa}', [BarangJasaController::class, 'destroy'])->name('produk.destroy');

    Route::get('/galeri', [GaleriController::class, 'index'])->name('galeri.index');
    Route::get('/galeri/create', [GaleriController::class, 'create'])->name('galeri.create');
    Route::post('/galeri', [GaleriController::class, 'store'])->name('galeri.store');
    Route::get('/galeri/{galeri}/edit', [GaleriController::class, 'edit'])->name('galeri.edit');
    Route::put('/galeri/{galeri}', [GaleriController::class, 'update'])->name('galeri.update');
    Route::patch('/galeri/{galeri}/status', [GaleriController::class, 'toggleStatus'])->name('galeri.status');
    Route::delete('/galeri/{galeri}', [GaleriController::class, 'destroy'])->name('galeri.destroy');

    Route::get('/customer', [CustomerController::class, 'index'])->name('customer.index');
    Route::get('/customer/create', [CustomerController::class, 'create'])->name('customer.create');
    Route::post('/customer', [CustomerController::class, 'store'])->name('customer.store');
    Route::get('/customer/{customer}/edit', [CustomerController::class, 'edit'])->name('customer.edit');
    Route::put('/customer/{customer}', [CustomerController::class, 'update'])->name('customer.update');
    Route::delete('/customer/{customer}', [CustomerController::class, 'destroy'])->name('customer.destroy');

    Route::get('/quotation', [QuotationController::class, 'index'])->name('quotation.index');
    Route::get('/quotation/create', [QuotationController::class, 'create'])->name('quotation.create');
    Route::post('/quotation', [QuotationController::class, 'store'])->name('quotation.store');
    Route::get('/quotation/{quotation}/pdf', [PdfController::class, 'quotation'])->name('quotation.pdf');
    Route::get('/quotation/{quotation}', [QuotationController::class, 'show'])->name('quotation.show');
    Route::get('/quotation/{quotation}/edit', [QuotationController::class, 'edit'])->name('quotation.edit');
    Route::put('/quotation/{quotation}', [QuotationController::class, 'update'])->name('quotation.update');
    Route::patch('/quotation/{quotation}/status', [QuotationController::class, 'updateStatus'])->name('quotation.status');

    Route::get('/po', [PoController::class, 'index'])->name('po.index');
    Route::get('/po/create', [PoController::class, 'create'])->name('po.create');
    Route::post('/po', [PoController::class, 'store'])->name('po.store');
    Route::get('/po/{po}/edit', [PoController::class, 'edit'])->name('po.edit');
    Route::get('/po/{po}/pdf', [PdfController::class, 'purchaseOrder'])->name('po.pdf');
    Route::patch('/po/{po}/status', [PoController::class, 'updateStatus'])->name('po.status');
    Route::put('/po/{po}', [PoController::class, 'update'])->name('po.update');
    Route::get('/po/{po}', [PoController::class, 'show'])->name('po.show');

    Route::get('/surat-jalan', [SuratJalanController::class, 'index'])->name('surat-jalan.index');
    Route::get('/surat-jalan/create/{po}', [SuratJalanController::class, 'create'])->name('surat-jalan.create');
    Route::post('/surat-jalan/{po}', [SuratJalanController::class, 'store'])->name('surat-jalan.store');
    Route::patch('/surat-jalan/{suratJalan}/terbitkan', [SuratJalanController::class, 'publish'])->name('surat-jalan.publish');
    Route::patch('/surat-jalan/{suratJalan}/terima', [SuratJalanController::class, 'receive'])->name('surat-jalan.receive');
    Route::patch('/surat-jalan/{suratJalan}/batal', [SuratJalanController::class, 'cancel'])->name('surat-jalan.cancel');
    Route::patch('/surat-jalan/{suratJalan}/catatan', [SuratJalanController::class, 'updateNotes'])->name('surat-jalan.notes');
    Route::get('/surat-jalan/{suratJalan}/pdf', [PdfController::class, 'deliveryNote'])->name('surat-jalan.pdf');
    Route::get('/surat-jalan/{suratJalan}', [SuratJalanController::class, 'show'])->name('surat-jalan.show');

    Route::get('/work-order', [WorkOrderController::class, 'index'])->name('work-order.index');
    Route::get('/work-order/create/{po}', [WorkOrderController::class, 'create'])->name('work-order.create');
    Route::post('/work-order/{po}', [WorkOrderController::class, 'store'])->name('work-order.store');
    Route::get('/work-order/{workOrder}/edit', [WorkOrderController::class, 'edit'])->name('work-order.edit');
    Route::put('/work-order/{workOrder}', [WorkOrderController::class, 'update'])->name('work-order.update');
    Route::patch('/work-order/{workOrder}/assign', [WorkOrderController::class, 'assign'])->name('work-order.assign');
    Route::patch('/work-order/{workOrder}/cancel', [WorkOrderController::class, 'cancel'])->name('work-order.cancel');
    Route::patch('/work-order/{workOrder}/catatan-admin', [WorkOrderController::class, 'updateAdminNotes'])->name('work-order.admin-notes');
    Route::get('/work-order/{workOrder}/pdf', [PdfController::class, 'workOrder'])->name('work-order.pdf');
    Route::get('/work-order/{workOrder}', [WorkOrderController::class, 'show'])->name('work-order.show');

    Route::get('/invoice', [InvoiceController::class, 'index'])->name('invoice.index');
    Route::get('/invoice/create/{po}', [InvoiceController::class, 'create'])->name('invoice.create');
    Route::post('/invoice/{po}', [InvoiceController::class, 'store'])->name('invoice.store');
    Route::get('/invoice/{invoice}/edit', [InvoiceController::class, 'edit'])->name('invoice.edit');
    Route::put('/invoice/{invoice}', [InvoiceController::class, 'update'])->name('invoice.update');
    Route::patch('/invoice/{invoice}/lunas', [InvoiceController::class, 'markPaid'])->name('invoice.lunas');
    Route::patch('/invoice/{invoice}/batalkan-pelunasan', [InvoiceController::class, 'reversePayment'])->name('invoice.reverse-payment');
    Route::patch('/invoice/{invoice}/batal', [InvoiceController::class, 'cancel'])->name('invoice.cancel');
    Route::patch('/invoice/{invoice}/catatan-pembayaran', [InvoiceController::class, 'updatePaymentNote'])->name('invoice.payment-note');
    Route::get('/invoice/{invoice}/pdf', [PdfController::class, 'invoice'])->name('invoice.pdf');
    Route::get('/invoice/{invoice}', [InvoiceController::class, 'show'])->name('invoice.show');

    Route::get('/stok', [StokController::class, 'index'])->name('stok.index');
    Route::post('/stok/penyesuaian', [StokController::class, 'adjust'])->name('stok.adjust');
    Route::get('/stok/{barangJasa}', [StokController::class, 'show'])->name('stok.show');

    Route::get('/pengaturan/whatsapp', [PengaturanWhatsAppController::class, 'edit'])->name('pengaturan-whatsapp.edit');
    Route::put('/pengaturan/whatsapp', [PengaturanWhatsAppController::class, 'update'])->name('pengaturan-whatsapp.update');

    Route::get('/petugas', [PetugasController::class, 'index'])->name('petugas.index');
    Route::get('/petugas/create', [PetugasController::class, 'create'])->name('petugas.create');
    Route::post('/petugas', [PetugasController::class, 'store'])->name('petugas.store');
    Route::get('/petugas/{petugas}/edit', [PetugasController::class, 'edit'])->name('petugas.edit');
    Route::put('/petugas/{petugas}', [PetugasController::class, 'update'])->name('petugas.update');
    Route::patch('/petugas/{petugas}/status', [PetugasController::class, 'toggleStatus'])->name('petugas.status');
    Route::delete('/petugas/{petugas}', [PetugasController::class, 'destroy'])->name('petugas.destroy');
});

Route::middleware(['auth', 'role:teknisi'])->group(function (): void {
    Route::get('/teknisi/work-order', [TechnicianWorkOrderController::class, 'index'])
        ->name('teknisi.work-order');
    Route::patch('/teknisi/work-order/{workOrder}/mulai', [TechnicianWorkOrderController::class, 'start'])
        ->name('teknisi.work-order.start');
    Route::patch('/teknisi/work-order/{workOrder}/catatan', [TechnicianWorkOrderController::class, 'notes'])
        ->name('teknisi.work-order.notes');
    Route::patch('/teknisi/work-order/{workOrder}/selesai', [TechnicianWorkOrderController::class, 'complete'])
        ->name('teknisi.work-order.complete');
    Route::get('/teknisi/work-order/{workOrder}/pdf', [PdfController::class, 'technicianWorkOrder'])
        ->name('teknisi.work-order.pdf');
    Route::get('/teknisi/work-order/{workOrder}', [TechnicianWorkOrderController::class, 'show'])
        ->name('teknisi.work-order.show');
});

Route::controller(StaffDashboardController::class)->middleware('auth')->group(function (): void {
    Route::get('/pimpinan/dashboard', 'pimpinan')
        ->middleware('role:pimpinan')
        ->name('pimpinan.dashboard');
});

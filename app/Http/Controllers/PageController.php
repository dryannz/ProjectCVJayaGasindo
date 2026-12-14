<?php

namespace App\Http\Controllers;

use App\Models\Galeri;
use App\Models\Lead;
use App\Support\Seo;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class PageController extends Controller
{
    public function home(): View
    {
        return view('pages.home');
    }

    public function about(): View
    {
        return view('pages.about');
    }

    public function services(): View
    {
        return view('pages.services');
    }

    public function gallery(): View
    {
        return view('pages.gallery', ['galeris' => Galeri::query()->aktif()->urutanTampil()->get()]);
    }

    public function contact(): View
    {
        return view('pages.contact');
    }

    /** Dibuat lewat route karena baris Sitemap harus memuat alamat lengkap dari APP_URL. */
    public function robots(): Response
    {
        $tertutup = ['/admin', '/teknisi', '/pimpinan', '/akun', '/login', '/rfq'];

        return response(implode("\n", [
            'User-agent: *',
            ...array_map(fn (string $jalur): string => "Disallow: {$jalur}", $tertutup),
            '',
            'Sitemap: '.Seo::rute('sitemap'),
            '',
        ]), 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }

    public function submitContact(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'phone' => ['required', 'string', 'max:30'],
            'message' => ['required', 'string', 'max:1000'],
            // Honeypot, sama seperti form RFQ: manusia tidak melihat kolom ini.
            'website' => ['nullable', 'max:0'],
        ]);

        Lead::create([
            'kode' => Lead::buatKode(),
            'nama' => $data['name'],
            'telepon' => $data['phone'],
            'catatan' => $data['message'],
            'jenis' => Lead::JENIS_KONTAK,
            'status' => Lead::STATUS_BARU,
            'pesan_whatsapp' => '',
            'ip_address' => $request->ip(),
        ]);

        return to_route('contact')->with('success', 'Terima kasih. Pesan Anda telah diterima oleh tim kami.');
    }
}

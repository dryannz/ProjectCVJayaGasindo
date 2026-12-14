<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\UpdatePengaturanWhatsAppRequest;
use App\Models\Lead;
use App\Models\Pengaturan;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class PengaturanWhatsAppController extends Controller
{
    public function edit(): View
    {
        return view('admin.pengaturan.whatsapp', [
            'whatsapp' => Pengaturan::nilai(Pengaturan::WHATSAPP),
            'template' => Pengaturan::nilai(Pengaturan::TEMPLATE_RFQ),
            'contoh' => Lead::contohPesanRfq(),
        ]);
    }

    public function update(UpdatePengaturanWhatsAppRequest $request): RedirectResponse
    {
        Pengaturan::simpan($request->validated());

        return to_route('admin.pengaturan-whatsapp.edit')->with('success', 'Pengaturan WhatsApp disimpan.');
    }
}

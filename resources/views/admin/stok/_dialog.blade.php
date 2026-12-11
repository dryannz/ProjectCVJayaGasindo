@foreach ([
    'masuk' => ['title' => 'Stok masuk', 'label' => 'Jumlah masuk', 'field' => 'qty', 'min' => 1, 'submit' => 'Catat stok masuk'],
    'koreksi' => ['title' => 'Koreksi stok', 'label' => 'Stok aktual hasil hitung', 'field' => 'stok_baru', 'min' => 0, 'submit' => 'Simpan koreksi'],
] as $action => $form)
    @php($restored = $errors->any() && old('action') === $action ? $restoredProduct : null)
    <dialog data-stock-dialog="{{ $action }}" data-stock="{{ (int) $restored?->stok }}" @if ($restored) data-open-on-load @endif aria-labelledby="stock-dialog-{{ $action }}" class="m-auto w-[min(28rem,calc(100%-2rem))] rounded-2xl bg-white p-0 text-slate-900 shadow-xl backdrop:bg-[#071a31]/60">
        <form method="POST" action="{{ route('admin.stok.adjust') }}" data-submit-once class="space-y-4 p-5 sm:p-6">
            @csrf
            <input type="hidden" name="action" value="{{ $action }}">
            <input type="hidden" name="idbarangjasa" value="{{ $restored?->idbarangjasa }}" data-stock-id>

            <div>
                <h2 id="stock-dialog-{{ $action }}" class="text-xl font-black text-[#0b1f3a]">{{ $form['title'] }}</h2>
                <p class="mt-1 text-sm leading-6 text-slate-600"><span data-stock-name class="font-bold text-slate-900">{{ $restored?->nama_barang }}</span><br>Stok tercatat: <span data-stock-current class="font-bold tabular-nums">{{ (int) $restored?->stok }}</span></p>
            </div>

            @if ($restored)
                <div data-stock-error class="rounded-xl border border-red-300 bg-red-50 px-4 py-3 text-sm text-red-900" role="alert">
                    @foreach ($errors->all() as $error)
                        <p>{{ $error }}</p>
                    @endforeach
                </div>
            @endif

            <div>
                <label for="{{ $action }}-amount" class="block text-sm font-bold text-[#0b1f3a]">{{ $form['label'] }}</label>
                <input id="{{ $action }}-amount" name="{{ $form['field'] }}" type="number" inputmode="numeric" min="{{ $form['min'] }}" step="1" required autofocus value="{{ $restored ? old($form['field']) : '' }}" data-stock-input class="mt-2 min-h-11 w-full rounded-lg border border-slate-500 px-3 text-base outline-none focus:border-[#0b1f3a] focus:ring-4 focus:ring-yellow-300">
                <p data-stock-preview class="mt-2 min-h-5 text-sm font-bold text-[#0b1f3a]" aria-live="polite"></p>
            </div>

            <div>
                <label for="{{ $action }}-note" class="block text-sm font-bold text-[#0b1f3a]">Keterangan</label>
                <textarea id="{{ $action }}-note" name="keterangan" rows="3" required maxlength="500" data-stock-note class="mt-2 w-full rounded-lg border border-slate-500 px-3 py-2 text-base outline-none focus:border-[#0b1f3a] focus:ring-4 focus:ring-yellow-300">{{ $restored ? old('keterangan') : '' }}</textarea>
            </div>

            <div class="flex flex-wrap justify-end gap-2">
                <button type="button" data-dialog-close class="min-h-11 rounded-lg border border-slate-400 px-4 text-sm font-bold text-[#0b1f3a] hover:bg-slate-50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#0b1f3a]">Batal</button>
                <button type="submit" data-busy-label="Menyimpan..." class="min-h-11 rounded-lg bg-[#0b1f3a] px-5 text-sm font-bold text-white hover:bg-[#15345d] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#0b1f3a] disabled:bg-slate-600">{{ $form['submit'] }}</button>
            </div>
        </form>
    </dialog>
@endforeach

@if (session('success'))
    <div class="mb-6 flex items-start gap-3 rounded-2xl border border-emerald-200 bg-white px-4 py-3 text-sm text-zinc-800">
        <span class="mt-0.5 grid h-5 w-5 shrink-0 place-items-center rounded-full bg-emerald-600 text-[11px] text-white">✓</span>
        <span>{{ session('success') }}</span>
    </div>
@endif
@if (session('error'))
    <div class="mb-6 flex items-start gap-3 rounded-2xl border border-red-200 bg-white px-4 py-3 text-sm text-zinc-800">
        <span class="mt-0.5 grid h-5 w-5 shrink-0 place-items-center rounded-full bg-red-600 text-[11px] font-bold text-white">!</span>
        <span>{{ session('error') }}</span>
    </div>
@endif
@if ($errors->any())
    <div class="mb-6 flex items-start gap-3 rounded-2xl border border-red-200 bg-white px-4 py-3 text-sm text-zinc-800">
        <span class="mt-0.5 grid h-5 w-5 shrink-0 place-items-center rounded-full bg-red-600 text-[11px] font-bold text-white">!</span>
        <div>
            <p class="font-semibold">Periksa kembali isian Anda:</p>
            <ul class="mt-1 list-disc pl-5 text-zinc-600">
                @foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach
            </ul>
        </div>
    </div>
@endif

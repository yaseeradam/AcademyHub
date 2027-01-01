<div class="space-y-5 pb-12">
    <x-page-header
        title="Receipt Designs &amp; Signatures"
        subtitle="Choose your official payment receipt layout and auto-generate or upload Bursar &amp; Principal signatures."
        accent="billing">
        <x-slot:actions>
            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('billing.index') }}"
                   class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl text-xs font-bold text-slate-700 bg-white hover:bg-slate-50 border border-slate-200 shadow-2xs transition">
                    <svg class="w-4 h-4 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
                    <span>Back to Billing</span>
                </a>
                <button wire:click="openPreview('{{ $receiptTemplate }}')" type="button"
                        class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl text-xs font-bold text-indigo-700 bg-indigo-50 hover:bg-indigo-100 border border-indigo-200 transition">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                    <span>Live Preview</span>
                </button>
                <button wire:click="save" wire:loading.attr="disabled" type="button"
                        class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl text-xs font-extrabold text-white bg-gradient-to-r from-emerald-600 to-teal-600 hover:from-emerald-700 hover:to-teal-700 shadow-md shadow-emerald-600/20 transition disabled:opacity-60">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M5 13l4 4L19 7"/></svg>
                    <span wire:loading.remove wire:target="save">Save Receipt Settings</span>
                    <span wire:loading wire:target="save">Saving...</span>
                </button>
            </div>
        </x-slot:actions>
    </x-page-header>

    @if ($savedMessage)
        <div class="rounded-2xl bg-gradient-to-r from-emerald-50 via-teal-50/70 to-white border border-emerald-200 px-4 py-3 flex items-center justify-between gap-3 text-xs font-bold text-emerald-900 shadow-2xs">
            <div class="flex items-center gap-2">
                <span class="w-6 h-6 rounded-lg bg-emerald-600 text-white flex items-center justify-center shrink-0">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                </span>
                <span>{{ $savedMessage }}</span>
            </div>
            <button wire:click="$set('savedMessage', '')" type="button" class="text-emerald-700 hover:text-emerald-950">&times;</button>
        </div>
    @endif

    {{-- 1. RECEIPT TEMPLATES GALLERY (Just like Report Card Designs) --}}
    <div class="rounded-2xl sm:rounded-3xl bg-gradient-to-br from-slate-50 via-emerald-50/30 to-white border border-slate-200/90 p-4 sm:p-6 shadow-xs space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-gradient-to-br from-emerald-500 to-teal-600 text-white flex items-center justify-center shadow-sm shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                </div>
                <div>
                    <h2 class="text-base font-black text-slate-900">1. Choose Receipt Design</h2>
                    <p class="text-xs text-slate-600">All 6 single-page A4 receipt designs automatically apply to Bursar downloads, Parent Portal, and WhatsApp receipts.</p>
                </div>
            </div>
            <span class="px-3 py-1 rounded-full bg-emerald-100/80 text-emerald-800 border border-emerald-200 text-[11px] font-extrabold">
                Active: {{ $templates[$receiptTemplate]['title'] ?? 'Royal Wave' }}
            </span>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
            @foreach ($templates as $key => $tpl)
                @php $isSelected = $receiptTemplate === $key; @endphp
                <div wire:click="$set('receiptTemplate', '{{ $key }}')"
                     class="group cursor-pointer rounded-2xl border p-4 transition-all duration-200 flex flex-col justify-between {{ $isSelected ? 'border-emerald-500 ring-3 ring-emerald-500/20 bg-white shadow-md' : 'border-slate-200/90 bg-white/85 hover:border-emerald-300 hover:shadow-sm' }}">
                    <div>
                        {{-- Miniature Visual Receipt Skeleton --}}
                        <div class="relative w-full rounded-xl border {{ $isSelected ? 'border-emerald-400' : 'border-slate-200' }} bg-white overflow-hidden mb-3 p-3 flex flex-col justify-between" style="height: 168px;">
                            @if ($isSelected)
                                <div class="absolute top-2 right-2 z-10 w-6 h-6 rounded-full bg-emerald-600 text-white flex items-center justify-center shadow">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7"/></svg>
                                </div>
                            @endif

                            @if ($key === 'royal')
                                <div class="absolute top-0 right-0 w-16 h-8 bg-[#0b2a5b] rounded-bl-3xl border-b-2 border-[#d4a024]"></div>
                                <div class="flex items-center gap-2">
                                    <div class="w-6 h-6 rounded-full bg-[#0b2a5b]/15 border border-[#0b2a5b]/30"></div>
                                    <div>
                                        <div class="text-[8px] font-black text-[#0b2a5b] tracking-wider">ROYAL WAVE</div>
                                        <div class="h-1 w-16 bg-slate-200 rounded mt-0.5"></div>
                                    </div>
                                </div>
                                <div class="mx-auto px-3 py-0.5 rounded bg-[#0b2a5b] text-white text-[6.5px] font-bold tracking-wider">PAYMENT RECEIPT</div>
                                <div class="space-y-1 border border-slate-300 rounded p-1.5">
                                    <div class="h-1.5 bg-[#0b2a5b] rounded w-full"></div>
                                    <div class="h-1 bg-slate-200 rounded w-5/6"></div>
                                    <div class="h-1 bg-slate-200 rounded w-2/3"></div>
                                </div>
                                <div class="flex items-center rounded border border-[#0b2a5b] overflow-hidden text-[7px] font-black">
                                    <span class="bg-[#0b2a5b] text-white px-2 py-0.5">AMOUNT PAID</span>
                                    <span class="bg-[#eef4fb] text-[#0b2a5b] flex-1 text-center py-0.5">&#8358;41,500.00</span>
                                </div>
                                <div class="h-2 -mx-3 -mb-3 bg-gradient-to-r from-[#d4a024] via-[#0b2a5b] to-[#0b2a5b]"></div>
                            @elseif ($key === 'classic')
                                <div class="border-2 border-slate-900 p-2 h-full flex flex-col justify-between">
                                    <div class="flex items-center justify-between border-b border-slate-900 pb-1">
                                        <span class="text-[7.5px] font-serif font-bold text-slate-950">CLASSIC VOUCHER</span>
                                        <span class="border border-slate-900 px-1 text-[6px] font-mono">REC-0005</span>
                                    </div>
                                    <div class="bg-slate-100 border-y border-slate-900 text-center text-[6px] font-bold py-0.5">OFFICIAL FEE RECEIPT</div>
                                    <div class="grid grid-cols-2 gap-1">
                                        <div class="h-2 border border-slate-400 bg-slate-50"></div>
                                        <div class="h-2 border border-slate-400 bg-slate-50"></div>
                                    </div>
                                    <div class="flex justify-between items-center border border-slate-900 text-[7px] font-bold">
                                        <span class="bg-slate-900 text-white px-1.5 py-0.5">TOTAL</span>
                                        <span class="px-1.5">&#8358;41,500.00</span>
                                    </div>
                                </div>
                            @elseif ($key === 'emerald')
                                <div class="-mx-3 -mt-3 bg-[#064e3b] border-b-2 border-[#d97706] px-3 py-2 flex items-center justify-between text-white">
                                    <span class="text-[7.5px] font-serif font-bold">GREENWOOD EMERALD</span>
                                    <span class="text-[6px] bg-[#022c22] border border-[#d97706] px-1.5 py-0.5 rounded text-amber-300">REC-0005</span>
                                </div>
                                <div class="grid grid-cols-2 gap-1.5 my-1">
                                    <div class="rounded bg-emerald-50 border border-emerald-200 p-1.5 space-y-1">
                                        <div class="h-1 w-8 bg-emerald-600 rounded"></div>
                                        <div class="h-1 w-12 bg-emerald-200 rounded"></div>
                                    </div>
                                    <div class="rounded bg-emerald-50 border border-emerald-200 p-1.5 space-y-1">
                                        <div class="h-1 w-8 bg-emerald-600 rounded"></div>
                                        <div class="h-1 w-12 bg-emerald-200 rounded"></div>
                                    </div>
                                </div>
                                <div class="flex items-center justify-between rounded border border-emerald-600 bg-emerald-50 overflow-hidden text-[7px] font-bold">
                                    <span class="bg-[#064e3b] text-amber-300 px-2 py-1">AMOUNT</span>
                                    <span class="px-2 text-[#064e3b] font-black">&#8358;41,500.00</span>
                                </div>
                                <div class="h-1.5 -mx-3 -mb-3 bg-[#064e3b] border-t border-[#d97706]"></div>
                            @elseif ($key === 'minimal')
                                <div class="h-1.5 -mx-3 -mt-3 bg-indigo-600"></div>
                                <div class="flex items-center justify-between">
                                    <span class="text-[8px] font-bold text-slate-900">Nordic Minimal</span>
                                    <span class="px-1.5 py-0.5 rounded-full bg-indigo-50 text-indigo-700 text-[5.5px] font-bold">VERIFIED</span>
                                </div>
                                <div class="rounded-lg bg-slate-50 border border-slate-200 p-2">
                                    <div class="text-[5.5px] text-slate-400 uppercase font-bold">Amount Received</div>
                                    <div class="text-[10px] font-black text-slate-900">&#8358;41,500.00</div>
                                </div>
                                <div class="space-y-1">
                                    <div class="flex justify-between border-b border-slate-100 pb-0.5"><span class="h-1 w-10 bg-slate-200 rounded"></span><span class="h-1 w-14 bg-slate-300 rounded"></span></div>
                                    <div class="flex justify-between border-b border-slate-100 pb-0.5"><span class="h-1 w-12 bg-slate-200 rounded"></span><span class="h-1 w-10 bg-slate-300 rounded"></span></div>
                                </div>
                            @elseif ($key === 'heritage')
                                <div class="border-2 border-[#1e3a8a] p-0.5 h-full bg-[#fffdf7]">
                                    <div class="border border-[#b45309] p-1.5 h-full flex flex-col justify-between text-center">
                                        <div>
                                            <div class="w-4 h-4 mx-auto rounded-full bg-blue-900/15 border border-amber-600"></div>
                                            <div class="text-[7px] font-serif font-bold text-[#1e3a8a] mt-0.5">ROYAL HERITAGE</div>
                                        </div>
                                        <div class="mx-auto px-2 py-0.5 bg-[#1e3a8a] text-amber-100 border border-[#b45309] text-[5.5px] font-bold">OFFICIAL RECEIPT</div>
                                        <div class="border border-[#b45309] bg-amber-50/80 py-0.5 px-1.5 flex justify-between text-[7px] font-bold">
                                            <span class="text-amber-800">SUM:</span>
                                            <span class="text-[#1e3a8a]">&#8358;41,500.00</span>
                                        </div>
                                    </div>
                                </div>
                            @else {{-- compact --}}
                                <div class="border border-slate-800 rounded-lg overflow-hidden">
                                    <div class="bg-slate-900 border-b-2 border-sky-500 px-2 py-1 flex justify-between items-center text-white">
                                        <span class="text-[7px] font-bold">COMPACT VOUCHER</span>
                                        <span class="text-[6px] text-sky-300">REC-0005</span>
                                    </div>
                                    <div class="p-1.5 space-y-1">
                                        <div class="grid grid-cols-2 gap-1">
                                            <div class="h-2 bg-slate-100 border border-slate-200"></div>
                                            <div class="h-2 bg-slate-100 border border-slate-200"></div>
                                        </div>
                                        <div class="flex justify-between items-center rounded border border-sky-500 bg-sky-50 text-[7px] font-bold">
                                            <span class="bg-sky-600 text-white px-1.5 py-0.5">PAID</span>
                                            <span class="px-1.5 text-slate-900">&#8358;41,500.00</span>
                                        </div>
                                    </div>
                                </div>
                                <div class="border-t border-dashed border-slate-300 text-center text-[6px] text-slate-400 pt-1">&#9986; Half-page A4 voucher</div>
                            @endif
                        </div>

                        <div class="flex items-center justify-between gap-2">
                            <h3 class="text-sm font-black text-slate-900">{{ $tpl['title'] }}</h3>
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold {{ $isSelected ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-100 text-slate-600' }}">
                                {{ $tpl['badge'] }}
                            </span>
                        </div>
                        <p class="mt-1 text-xs text-slate-500 leading-relaxed">{{ $tpl['desc'] }}</p>
                    </div>

                    <div class="mt-3 pt-2.5 border-t border-slate-100 flex items-center justify-between gap-2">
                        <span class="text-[11px] font-extrabold {{ $isSelected ? 'text-emerald-700' : 'text-slate-400 group-hover:text-emerald-600' }}">
                            {{ $isSelected ? '✓ Selected Design' : 'Click to Select' }}
                        </span>
                        <button wire:click.stop="openPreview('{{ $key }}')" type="button"
                                class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg text-[11px] font-bold text-indigo-700 bg-indigo-50 hover:bg-indigo-100 transition">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                            Preview
                        </button>
                    </div>
                </div>
            @endforeach
        </div>
    </div>

    {{-- 2. SIGNATURE STUDIO (Write Name -> Auto Handwritten Signature OR Upload Image) --}}
    <div class="rounded-2xl sm:rounded-3xl bg-white border border-slate-200/90 p-4 sm:p-6 shadow-xs space-y-5">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 pb-4">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-gradient-to-br from-indigo-500 to-violet-600 text-white flex items-center justify-center shadow-sm shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"/></svg>
                </div>
                <div>
                    <h2 class="text-base font-black text-slate-900">2. Receipt &amp; Payslip Signature Studio</h2>
                    <p class="text-xs text-slate-600">Type any name or initials to auto-create a fountain-pen cursive signature (like "yk"), or upload a scanned signature image.</p>
                </div>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-5">
            {{-- BURSAR SIGNATORY CARD --}}
            <div class="rounded-2xl bg-gradient-to-br from-indigo-50/50 via-white to-white border border-indigo-200/80 p-4 sm:p-5 space-y-4">
                <div class="flex items-center justify-between gap-2">
                    <div>
                        <span class="text-[10px] font-extrabold uppercase tracking-wider text-indigo-700 bg-indigo-100/80 px-2 py-0.5 rounded-full">Primary Signatory</span>
                        <h3 class="text-sm font-black text-slate-900 mt-1">Bursar / Cashier Signature</h3>
                    </div>
                    <div class="w-36">
                        <label class="block text-[10px] font-bold uppercase text-slate-500 mb-0.5">Title Label</label>
                        <input type="text" wire:model.live.debounce.400ms="bursarTitle" placeholder="Bursar"
                               class="w-full rounded-xl border border-slate-200 bg-white px-2.5 py-1.5 text-xs font-bold text-slate-800 focus:border-indigo-500">
                    </div>
                </div>

                {{-- Mode Switcher --}}
                <div class="grid grid-cols-3 gap-1.5 p-1 rounded-xl bg-slate-100">
                    <button type="button" wire:click="$set('bursarSigMode', 'generated')"
                            class="py-1.5 px-2 rounded-lg text-[11px] font-extrabold transition {{ $bursarSigMode === 'generated' ? 'bg-white text-indigo-700 shadow-2xs' : 'text-slate-600 hover:text-slate-900' }}">
                        Write Name
                    </button>
                    <button type="button" wire:click="$set('bursarSigMode', 'upload')"
                            class="py-1.5 px-2 rounded-lg text-[11px] font-extrabold transition {{ $bursarSigMode === 'upload' ? 'bg-white text-indigo-700 shadow-2xs' : 'text-slate-600 hover:text-slate-900' }}">
                        Upload Image
                    </button>
                    <button type="button" wire:click="$set('bursarSigMode', 'blank')"
                            class="py-1.5 px-2 rounded-lg text-[11px] font-extrabold transition {{ $bursarSigMode === 'blank' ? 'bg-white text-indigo-700 shadow-2xs' : 'text-slate-600 hover:text-slate-900' }}">
                        Blank Line
                    </button>
                </div>

                @if ($bursarSigMode === 'generated')
                    <div class="space-y-3">
                        <div>
                            <label class="block text-xs font-extrabold text-slate-700 mb-1">Write Name or Initials to Generate Signature</label>
                            <input type="text" wire:model.live.debounce.250ms="bursarSigName" maxlength="40"
                                   placeholder="e.g. Yasir Adamu, Y.K., or yk"
                                   class="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2 text-sm font-semibold text-slate-900 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/15">
                        </div>
                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="block text-[11px] font-bold text-slate-600 mb-1">Handwriting Style</label>
                                <select wire:model.live="bursarSigStyle"
                                        class="w-full rounded-xl border border-slate-200 bg-white px-3 py-1.5 text-xs font-bold text-slate-800">
                                    @foreach ($sigStyles as $sKey => $sLabel)
                                        <option value="{{ $sKey }}">{{ $sLabel }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="block text-[11px] font-bold text-slate-600 mb-1">Pen Ink Color</label>
                                <select wire:model.live="bursarSigColor"
                                        class="w-full rounded-xl border border-slate-200 bg-white px-3 py-1.5 text-xs font-bold text-slate-800">
                                    @foreach ($sigColors as $cHex => $cLabel)
                                        <option value="{{ $cHex }}">{{ $cLabel }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                    </div>
                @elseif ($bursarSigMode === 'upload')
                    <div class="space-y-2.5">
                        <label class="block text-xs font-extrabold text-slate-700">Upload Transparent PNG / JPG Signature (Max 2MB)</label>
                        <input type="file" wire:model="bursarSigUpload" accept="image/png,image/jpeg,image/webp"
                               class="w-full text-xs text-slate-600 file:mr-2.5 file:py-1.5 file:px-3 file:rounded-xl file:border-0 file:text-xs file:font-bold file:bg-indigo-100 file:text-indigo-800 hover:file:bg-indigo-200">
                        <div wire:loading wire:target="bursarSigUpload" class="text-[11px] font-bold text-indigo-600">Uploading signature preview...</div>
                        @error('bursarSigUpload') <span class="block text-xs font-bold text-rose-600">{{ $message }}</span> @enderror
                        @if ($existingBursarSigImage)
                            <button type="button" wire:click="removeBursarImage" class="text-[11px] font-bold text-rose-600 hover:underline">
                                Remove saved signature image
                            </button>
                        @endif
                    </div>
                @else
                    <p class="text-xs text-slate-500 py-2">
                        The receipt will leave an empty signing space above the <strong>{{ $bursarTitle ?: 'Bursar' }}</strong> line for physical pen &amp; stamp endorsement.
                    </p>
                @endif

                {{-- Live Signature Paper Preview --}}
                <div class="rounded-xl bg-white border border-dashed border-slate-300 p-4 text-center">
                    <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400 mb-1">Live Receipt Signature Preview</div>
                    <div class="h-14 flex items-end justify-center">
                        @if ($bursarSigMode === 'generated')
                            <div class="h-12 w-44 flex items-center justify-center [&>svg]:h-12 [&>svg]:w-auto">
                                {!! $bursarSvg !!}
                            </div>
                        @elseif ($bursarSigMode === 'upload')
                            @if ($bursarSigUpload)
                                <img src="{{ $bursarSigUpload->temporaryUrl() }}" class="max-h-12 max-w-[170px] object-contain" alt="Preview">
                            @elseif ($bursarImgUri)
                                <img src="{{ $bursarImgUri }}" class="max-h-12 max-w-[170px] object-contain" alt="Saved Signature">
                            @else
                                <span class="text-xs italic text-slate-400 pb-2">Select an image file above</span>
                            @endif
                        @else
                            <span class="text-[11px] italic text-slate-300 pb-2">(Manual wet-ink signature space)</span>
                        @endif
                    </div>
                    <div class="border-t border-slate-800 w-48 mx-auto pt-1 text-xs font-bold text-slate-900">
                        {{ $bursarTitle ?: 'Bursar' }}
                    </div>
                </div>
            </div>

            {{-- PRINCIPAL / SECOND SIGNATORY CARD --}}
            <div class="rounded-2xl bg-gradient-to-br from-emerald-50/50 via-white to-white border border-emerald-200/80 p-4 sm:p-5 space-y-4">
                <div class="flex items-center justify-between gap-2">
                    <div>
                        <div class="flex items-center gap-2">
                            <span class="text-[10px] font-extrabold uppercase tracking-wider text-emerald-700 bg-emerald-100/80 px-2 py-0.5 rounded-full">Co-Signatory</span>
                            <label class="inline-flex items-center gap-1.5 cursor-pointer">
                                <input type="checkbox" wire:model.live="showPrincipalSig" class="rounded border-slate-300 text-emerald-600 focus:ring-emerald-500 w-3.5 h-3.5">
                                <span class="text-[11px] font-bold text-slate-700">Show on Receipt</span>
                            </label>
                        </div>
                        <h3 class="text-sm font-black text-slate-900 mt-1">Principal / Director Signature</h3>
                    </div>
                    <div class="w-36">
                        <label class="block text-[10px] font-bold uppercase text-slate-500 mb-0.5">Title Label</label>
                        <input type="text" wire:model.live.debounce.400ms="principalTitle" placeholder="Principal"
                               @disabled(!$showPrincipalSig)
                               class="w-full rounded-xl border border-slate-200 bg-white px-2.5 py-1.5 text-xs font-bold text-slate-800 focus:border-emerald-500 disabled:opacity-50">
                    </div>
                </div>

                <div class="{{ !$showPrincipalSig ? 'opacity-45 pointer-events-none' : '' }} space-y-4">
                    <div class="grid grid-cols-3 gap-1.5 p-1 rounded-xl bg-slate-100">
                        <button type="button" wire:click="$set('principalSigMode', 'generated')"
                                class="py-1.5 px-2 rounded-lg text-[11px] font-extrabold transition {{ $principalSigMode === 'generated' ? 'bg-white text-emerald-700 shadow-2xs' : 'text-slate-600 hover:text-slate-900' }}">
                            Write Name
                        </button>
                        <button type="button" wire:click="$set('principalSigMode', 'upload')"
                                class="py-1.5 px-2 rounded-lg text-[11px] font-extrabold transition {{ $principalSigMode === 'upload' ? 'bg-white text-emerald-700 shadow-2xs' : 'text-slate-600 hover:text-slate-900' }}">
                            Upload Image
                        </button>
                        <button type="button" wire:click="$set('principalSigMode', 'blank')"
                                class="py-1.5 px-2 rounded-lg text-[11px] font-extrabold transition {{ $principalSigMode === 'blank' ? 'bg-white text-emerald-700 shadow-2xs' : 'text-slate-600 hover:text-slate-900' }}">
                            Blank Line
                        </button>
                    </div>

                    @if ($principalSigMode === 'generated')
                        <div class="space-y-3">
                            <div>
                                <label class="block text-xs font-extrabold text-slate-700 mb-1">Write Name or Initials to Generate Signature</label>
                                <input type="text" wire:model.live.debounce.250ms="principalSigName" maxlength="40"
                                       placeholder="e.g. Dr. Musa Ibrahim, M.I., or yk"
                                       class="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2 text-sm font-semibold text-slate-900 focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/15">
                            </div>
                            <div class="grid grid-cols-2 gap-3">
                                <div>
                                    <label class="block text-[11px] font-bold text-slate-600 mb-1">Handwriting Style</label>
                                    <select wire:model.live="principalSigStyle"
                                            class="w-full rounded-xl border border-slate-200 bg-white px-3 py-1.5 text-xs font-bold text-slate-800">
                                        @foreach ($sigStyles as $sKey => $sLabel)
                                            <option value="{{ $sKey }}">{{ $sLabel }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div>
                                    <label class="block text-[11px] font-bold text-slate-600 mb-1">Pen Ink Color</label>
                                    <select wire:model.live="principalSigColor"
                                            class="w-full rounded-xl border border-slate-200 bg-white px-3 py-1.5 text-xs font-bold text-slate-800">
                                        @foreach ($sigColors as $cHex => $cLabel)
                                            <option value="{{ $cHex }}">{{ $cLabel }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                        </div>
                    @elseif ($principalSigMode === 'upload')
                        <div class="space-y-2.5">
                            <label class="block text-xs font-extrabold text-slate-700">Upload Transparent PNG / JPG Signature (Max 2MB)</label>
                            <input type="file" wire:model="principalSigUpload" accept="image/png,image/jpeg,image/webp"
                                   class="w-full text-xs text-slate-600 file:mr-2.5 file:py-1.5 file:px-3 file:rounded-xl file:border-0 file:text-xs file:font-bold file:bg-emerald-100 file:text-emerald-800 hover:file:bg-emerald-200">
                            <div wire:loading wire:target="principalSigUpload" class="text-[11px] font-bold text-emerald-600">Uploading signature preview...</div>
                            @error('principalSigUpload') <span class="block text-xs font-bold text-rose-600">{{ $message }}</span> @enderror
                            @if ($existingPrincipalSigImage)
                                <button type="button" wire:click="removePrincipalImage" class="text-[11px] font-bold text-rose-600 hover:underline">
                                    Remove saved signature image
                                </button>
                            @endif
                        </div>
                    @else
                        <p class="text-xs text-slate-500 py-2">
                            The receipt will leave an empty signing space above the <strong>{{ $principalTitle ?: 'Principal' }}</strong> line for physical pen &amp; stamp endorsement.
                        </p>
                    @endif

                    <div class="rounded-xl bg-white border border-dashed border-slate-300 p-4 text-center">
                        <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400 mb-1">Live Receipt Signature Preview</div>
                        <div class="h-14 flex items-end justify-center">
                            @if ($principalSigMode === 'generated')
                                <div class="h-12 w-44 flex items-center justify-center [&>svg]:h-12 [&>svg]:w-auto">
                                    {!! $principalSvg !!}
                                </div>
                            @elseif ($principalSigMode === 'upload')
                                @if ($principalSigUpload)
                                    <img src="{{ $principalSigUpload->temporaryUrl() }}" class="max-h-12 max-w-[170px] object-contain" alt="Preview">
                                @elseif ($principalImgUri)
                                    <img src="{{ $principalImgUri }}" class="max-h-12 max-w-[170px] object-contain" alt="Saved Signature">
                                @else
                                    <span class="text-xs italic text-slate-400 pb-2">Select an image file above</span>
                                @endif
                            @else
                                <span class="text-[11px] italic text-slate-300 pb-2">(Manual wet-ink signature space)</span>
                            @endif
                        </div>
                        <div class="border-t border-slate-800 w-48 mx-auto pt-1 text-xs font-bold text-slate-900">
                            {{ $principalTitle ?: 'Principal' }}
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- 3. RECEIPT DISPLAY OPTIONS --}}
    <div class="rounded-2xl sm:rounded-3xl bg-white border border-slate-200/90 p-4 sm:p-6 shadow-xs space-y-4">
        <h2 class="text-base font-black text-slate-900">3. Receipt Content &amp; Notes</h2>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <label class="flex items-start gap-3 p-3.5 rounded-xl bg-slate-50/80 border border-slate-200/80 cursor-pointer hover:bg-slate-50">
                <input type="checkbox" wire:model="showBalance" class="mt-0.5 rounded border-slate-300 text-emerald-600 focus:ring-emerald-500 w-4 h-4">
                <div>
                    <div class="text-xs font-extrabold text-slate-900">Show Term Fee Balance Status</div>
                    <div class="text-[11px] text-slate-500 mt-0.5">Displays remaining balance or "PAID IN FULL" based on the student's term fee structure.</div>
                </div>
            </label>

            <label class="flex items-start gap-3 p-3.5 rounded-xl bg-slate-50/80 border border-slate-200/80 cursor-pointer hover:bg-slate-50">
                <input type="checkbox" wire:model="showWatermark" class="mt-0.5 rounded border-slate-300 text-emerald-600 focus:ring-emerald-500 w-4 h-4">
                <div>
                    <div class="text-xs font-extrabold text-slate-900">Show School Crest Watermark</div>
                    <div class="text-[11px] text-slate-500 mt-0.5">Adds a subtle background watermark of your school logo for anti-forgery authenticity.</div>
                </div>
            </label>
        </div>

        <div>
            <label class="block text-xs font-extrabold text-slate-700 mb-1">Custom Receipt Notes (Optional — one bullet per line)</label>
            <textarea wire:model="footerNote" rows="3"
                      placeholder="Leave blank to use the standard 4 official receipt notes..."
                      class="w-full rounded-xl border border-slate-200 bg-slate-50/60 px-3.5 py-2 text-xs font-medium text-slate-800 focus:border-emerald-500 focus:bg-white"></textarea>
        </div>

        <div class="pt-2 flex items-center justify-end gap-2.5">
            <button wire:click="openPreview('{{ $receiptTemplate }}')" type="button"
                    class="px-4 py-2.5 rounded-xl text-xs font-bold text-indigo-700 bg-indigo-50 hover:bg-indigo-100 border border-indigo-200 transition">
                Preview Selected Receipt
            </button>
            <button wire:click="save" wire:loading.attr="disabled" type="button"
                    class="px-5 py-2.5 rounded-xl text-xs font-extrabold text-white bg-gradient-to-r from-emerald-600 to-teal-600 hover:from-emerald-700 hover:to-teal-700 shadow-md shadow-emerald-600/20 transition disabled:opacity-60">
                <span wire:loading.remove wire:target="save">Save All Receipt Settings</span>
                <span wire:loading wire:target="save">Saving...</span>
            </button>
        </div>
    </div>

    {{-- LIVE PREVIEW MODAL --}}
    @if ($showPreviewModal)
        @php
            $htmlPreviewUrl = route('billing.receipt-settings.preview', ['template' => $previewTemplateKey]) . '?html=1&' . $this->previewQuery;
            $pdfPreviewUrl  = route('billing.receipt-settings.preview', ['template' => $previewTemplateKey]) . '?pdf=1&' . $this->previewQuery;
        @endphp
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/65 backdrop-blur-xs p-3 sm:p-5" role="dialog" aria-modal="true">
            <div class="w-full max-w-4xl rounded-3xl bg-white shadow-2xl border border-slate-200 overflow-hidden flex flex-col h-[88vh]">
                <div class="px-5 py-3.5 border-b border-slate-100 bg-slate-50 flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <h3 class="text-sm sm:text-base font-black text-slate-900">{{ $previewTemplateTitle }} — Live Receipt Preview</h3>
                        <p class="text-[11px] text-slate-500">Previewing with your current signature and display settings.</p>
                    </div>
                    <div class="flex items-center gap-2">
                        @if ($receiptTemplate !== $previewTemplateKey)
                            <button wire:click="$set('receiptTemplate', '{{ $previewTemplateKey }}')" type="button"
                                    class="px-3 py-1.5 rounded-xl text-xs font-extrabold bg-emerald-600 hover:bg-emerald-700 text-white">
                                Use This Design
                            </button>
                        @endif
                        <a href="{{ $pdfPreviewUrl }}" target="_blank"
                           class="inline-flex items-center gap-1 px-3 py-1.5 rounded-xl text-xs font-bold bg-indigo-50 text-indigo-700 hover:bg-indigo-100 border border-indigo-200">
                            Open A4 PDF
                        </a>
                        <button wire:click="$set('showPreviewModal', false)" type="button"
                                class="rounded-xl p-1.5 text-slate-400 hover:bg-slate-200/70 hover:text-slate-700">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"/></svg>
                        </button>
                    </div>
                </div>
                <div class="flex-1 bg-slate-200/70 p-2 sm:p-4 overflow-hidden">
                    <iframe src="{{ $htmlPreviewUrl }}" class="w-full h-full rounded-xl bg-white shadow border border-slate-200"></iframe>
                </div>
            </div>
        </div>
    @endif
</div>

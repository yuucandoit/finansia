<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Profile') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
            <div class="p-4 sm:p-8 bg-white shadow sm:rounded-lg">
                <div class="max-w-xl">
                    @include('profile.partials.update-profile-information-form')
                </div>
            </div>

            <div class="p-4 sm:p-8 bg-white shadow sm:rounded-lg">
                <div class="max-w-xl">
                    @include('profile.partials.update-password-form')
                </div>
            </div>

            <div class="p-4 sm:p-8 bg-white shadow sm:rounded-lg">
                <div class="max-w-xl space-y-4">
                    <div>
                        <h3 class="text-lg font-medium text-gray-900">Siklus Gajian (Payday-to-Payday Cycle)</h3>
                        <p class="text-sm text-gray-600 mt-1">
                            Tentukan tanggal gajian Anda agar filter transaksi, batas aman belanja harian, dan hitung mundur gajian mengikuti siklus P2P Anda.
                        </p>
                    </div>

                    @if(session('payday_status'))
                        <div class="p-3 rounded-lg bg-emerald-50 border border-emerald-200 text-xs font-semibold text-emerald-800">
                            {{ session('payday_status') }}
                        </div>
                    @endif

                    <form method="POST" action="{{ route('profile.payday.update') }}" class="space-y-3">
                        @csrf
                        @method('PATCH')
                        <div class="flex flex-wrap items-center gap-3">
                            <div>
                                <label class="block text-xs font-bold text-gray-700 mb-1">Tanggal Gajian (1–31)</label>
                                <input type="number" name="payday_day" min="1" max="31" required
                                       value="{{ old('payday_day', auth()->user()->payday_day ?? 1) }}"
                                       class="w-28 px-3 py-2 text-xs font-bold rounded-md border border-gray-300">
                            </div>
                            <label class="flex items-center gap-2 text-xs text-gray-700 pt-5">
                                <input type="checkbox" name="payday_weekend_adjust" value="1"
                                       {{ old('payday_weekend_adjust', auth()->user()->payday_weekend_adjust) ? 'checked' : '' }}
                                       class="rounded border-gray-300 text-indigo-600">
                                <span>Geser ke hari Jumat jika jatuh di akhir pekan</span>
                            </label>
                        </div>
                        <button type="submit" class="px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold uppercase tracking-widest rounded-md transition">
                            Simpan Tanggal Payday
                        </button>
                    </form>
                </div>
            </div>

            <div class="p-4 sm:p-8 bg-white shadow sm:rounded-lg" id="ai-settings">
                <div class="max-w-xl space-y-4">
                    <div class="flex flex-wrap items-start justify-between gap-2">
                        <div>
                            <h3 class="text-lg font-medium text-gray-900">Pengaturan AI Pribadi (OpenAI-Compatible)</h3>
                            <p class="text-sm text-gray-600 mt-1">
                                Hubungkan endpoint &amp; API Key OpenAI-Compatible milik Anda sendiri (OpenAI, Gemini, Groq, OpenRouter, Ollama) dengan streaming jawaban langsung dan tanpa batas kuota gratis.
                            </p>
                        </div>
                        @if(auth()->user()->hasCustomAiConfig())
                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-bold bg-emerald-100 text-emerald-800 border border-emerald-200">
                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                Custom AI Aktif
                            </span>
                        @else
                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-bold bg-slate-100 text-slate-600 border border-slate-200">
                                Default OpenRouter Gratis
                            </span>
                        @endif
                    </div>

                    @if(session('ai_status'))
                        <div class="p-3 rounded-lg bg-emerald-50 border border-emerald-200 text-xs font-semibold text-emerald-800">
                            {{ session('ai_status') }}
                        </div>
                    @endif
                    @if(session('ai_error'))
                        <div class="p-3 rounded-lg bg-rose-50 border border-rose-200 text-xs font-semibold text-rose-800">
                            {{ session('ai_error') }}
                        </div>
                    @endif

                    <div>
                        <span class="block text-[11px] font-bold uppercase tracking-wider text-gray-500 mb-1.5">Preset Cepat Provider</span>
                        <div class="flex flex-wrap gap-1.5">
                            <button type="button" onclick="applyAiPreset('https://api.openai.com/v1', 'gpt-4o-mini')" class="px-2.5 py-1 rounded-md text-xs font-semibold bg-slate-100 hover:bg-indigo-50 hover:text-indigo-700 text-slate-700 border border-slate-200 transition">OpenAI</button>
                            <button type="button" onclick="applyAiPreset('https://generativelanguage.googleapis.com/v1beta/openai', 'gemini-2.5-flash')" class="px-2.5 py-1 rounded-md text-xs font-semibold bg-slate-100 hover:bg-indigo-50 hover:text-indigo-700 text-slate-700 border border-slate-200 transition">Gemini</button>
                            <button type="button" onclick="applyAiPreset('https://api.groq.com/openai/v1', 'llama-3.3-70b-versatile')" class="px-2.5 py-1 rounded-md text-xs font-semibold bg-slate-100 hover:bg-indigo-50 hover:text-indigo-700 text-slate-700 border border-slate-200 transition">Groq</button>
                            <button type="button" onclick="applyAiPreset('https://openrouter.ai/api/v1', 'openai/gpt-4o-mini')" class="px-2.5 py-1 rounded-md text-xs font-semibold bg-slate-100 hover:bg-indigo-50 hover:text-indigo-700 text-slate-700 border border-slate-200 transition">OpenRouter</button>
                            <button type="button" onclick="applyAiPreset('http://localhost:11434/v1', 'llama3.2')" class="px-2.5 py-1 rounded-md text-xs font-semibold bg-slate-100 hover:bg-indigo-50 hover:text-indigo-700 text-slate-700 border border-slate-200 transition">Ollama Local</button>
                        </div>
                    </div>

                    <form method="POST" action="{{ route('profile.ai.update') }}" class="space-y-3">
                        @csrf
                        @method('PATCH')

                        <div>
                            <label for="ai_base_url" class="block text-xs font-bold text-gray-700 mb-1">Base URL (OpenAI-Compatible)</label>
                            <input id="ai_base_url" type="url" name="ai_base_url" required
                                   value="{{ old('ai_base_url', auth()->user()->ai_base_url) }}"
                                   placeholder="https://api.openai.com/v1"
                                   class="w-full px-3 py-2 text-xs rounded-md border border-gray-300 focus:border-indigo-500 focus:ring-indigo-500">
                            @error('ai_base_url')
                                <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="ai_model" class="block text-xs font-bold text-gray-700 mb-1">Model AI</label>
                            <input id="ai_model" type="text" name="ai_model" required
                                   value="{{ old('ai_model', auth()->user()->ai_model) }}"
                                   placeholder="gpt-4o-mini"
                                   class="w-full px-3 py-2 text-xs rounded-md border border-gray-300 focus:border-indigo-500 focus:ring-indigo-500">
                            @error('ai_model')
                                <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="ai_api_key" class="block text-xs font-bold text-gray-700 mb-1">API Token / Key</label>
                            <input id="ai_api_key" type="password" name="ai_api_key" autocomplete="off"
                                   placeholder="{{ auth()->user()->hasCustomAiConfig() ? 'Tersimpan terenkripsi (kosongkan jika tidak mengubah)' : 'sk-...' }}"
                                   class="w-full px-3 py-2 text-xs rounded-md border border-gray-300 focus:border-indigo-500 focus:ring-indigo-500">
                            @error('ai_api_key')
                                <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div id="ai-test-feedback" class="hidden p-2.5 rounded-lg text-xs font-medium"></div>

                        <div class="flex flex-wrap items-center gap-2 pt-1">
                            <button type="submit" class="px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold uppercase tracking-widest rounded-md transition">
                                Simpan Pengaturan AI
                            </button>
                            <button type="button" id="ai-test-btn" onclick="testCustomAiConnection()" class="px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-800 text-xs font-bold uppercase tracking-widest rounded-md border border-slate-300 transition">
                                Test Koneksi
                            </button>
                        </div>
                    </form>

                    @if(auth()->user()->hasCustomAiConfig())
                        <form method="POST" action="{{ route('profile.ai.reset') }}" class="pt-1">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="text-xs font-semibold text-rose-600 hover:text-rose-800 underline">
                                Reset ke Default (Gunakan OpenRouter Gratis)
                            </button>
                        </form>
                    @endif
                </div>
            </div>

            <script>
                function applyAiPreset(baseUrl, model) {
                    const urlInput = document.getElementById('ai_base_url');
                    const modelInput = document.getElementById('ai_model');
                    if (urlInput) urlInput.value = baseUrl;
                    if (modelInput) modelInput.value = model;
                }

                async function testCustomAiConnection() {
                    const btn = document.getElementById('ai-test-btn');
                    const feedback = document.getElementById('ai-test-feedback');
                    const baseUrl = document.getElementById('ai_base_url')?.value || '';
                    const model = document.getElementById('ai_model')?.value || '';
                    const apiKey = document.getElementById('ai_api_key')?.value || '';

                    btn.disabled = true;
                    btn.textContent = 'Menguji...';
                    feedback.className = 'p-2.5 rounded-lg text-xs font-medium bg-slate-50 border border-slate-200 text-slate-700';
                    feedback.textContent = 'Menghubungi endpoint via Python OpenAI-Compatible runner...';

                    try {
                        const res = await fetch('{{ route('profile.ai.test') }}', {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
                                'Accept': 'application/json',
                            },
                            body: JSON.stringify({ ai_base_url: baseUrl, ai_model: model, ai_api_key: apiKey }),
                        });
                        const data = await res.json();
                        if (res.ok && data.ok) {
                            feedback.className = 'p-2.5 rounded-lg text-xs font-medium bg-emerald-50 border border-emerald-200 text-emerald-800';
                            feedback.textContent = data.message || 'Koneksi berhasil!';
                        } else {
                            feedback.className = 'p-2.5 rounded-lg text-xs font-medium bg-rose-50 border border-rose-200 text-rose-800';
                            feedback.textContent = data.message || 'Gagal terhubung ke endpoint.';
                        }
                    } catch (e) {
                        feedback.className = 'p-2.5 rounded-lg text-xs font-medium bg-rose-50 border border-rose-200 text-rose-800';
                        feedback.textContent = 'Terjadi kesalahan jaringan saat menguji koneksi.';
                    } finally {
                        btn.disabled = false;
                        btn.textContent = 'Test Koneksi';
                    }
                }
            </script>

            <div class="p-4 sm:p-8 bg-white shadow sm:rounded-lg" id="telegram-settings">
                <div class="max-w-xl space-y-4">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <h3 class="text-lg font-medium text-gray-900">Telegram Bot Copilot</h3>
                            <p class="text-sm text-gray-600">Setup Telegram Chat ID Anda untuk catat transaksi cepat, daily digest akhir bulan, export e-statement, setup anggaran, &amp; financial advice.</p>
                        </div>
                        <div class="flex items-center gap-2">
                            @php
                                $botUsername = ltrim((string) config('services.telegram.bot_username', 'finansia_finance_bot'), '@');
                                $botDeepLink = auth()->user()->telegram_link_code
                                    ? "https://t.me/{$botUsername}?start=" . auth()->user()->telegram_link_code
                                    : "https://t.me/{$botUsername}";
                            @endphp
                            <a href="{{ $botDeepLink }}" target="_blank" rel="noopener noreferrer"
                               class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full text-xs font-bold bg-sky-50 text-sky-700 border border-sky-200 hover:bg-sky-100 transition">
                                <span>Buka @{{ $botUsername }}</span>
                                <span aria-hidden="true">↗</span>
                            </a>
                            @if(auth()->user()->telegram_chat_id)
                                <span class="px-2.5 py-1 rounded-full text-xs font-bold bg-emerald-100 text-emerald-700">Terhubung</span>
                            @else
                                <span class="px-2.5 py-1 rounded-full text-xs font-bold bg-gray-100 text-gray-600">Belum Terhubung</span>
                            @endif
                        </div>
                    </div>

                    @if(session('telegram_status'))
                        <div class="p-3 rounded-lg bg-emerald-50 border border-emerald-200 text-xs font-semibold text-emerald-800">
                            {{ session('telegram_status') }}
                        </div>
                    @endif
                    @if(session('telegram_error'))
                        <div class="p-3 rounded-lg bg-rose-50 border border-rose-200 text-xs font-semibold text-rose-800">
                            {{ session('telegram_error') }}
                        </div>
                    @endif

                    <form method="POST" action="{{ route('profile.telegram.chat-id') }}" class="space-y-3">
                        @csrf
                        @method('PATCH')
                        <div>
                            <label for="telegram_chat_id" class="block text-xs font-bold text-gray-700 mb-1">Telegram Chat ID</label>
                            <div class="flex flex-wrap items-center gap-2">
                                <input id="telegram_chat_id" type="text" name="telegram_chat_id" required
                                       value="{{ old('telegram_chat_id', auth()->user()->telegram_chat_id) }}"
                                       placeholder="Contoh: 123456789 (cek via @userinfobot)"
                                       class="flex-1 min-w-[200px] px-3 py-2 text-xs font-mono rounded-md border border-gray-300 focus:border-sky-500 focus:ring-sky-500">
                                <button type="submit" class="px-4 py-2 bg-sky-600 hover:bg-sky-700 text-white text-xs font-bold uppercase tracking-widest rounded-md transition">
                                    Simpan ID Telegram
                                </button>
                            </div>
                            <p class="mt-1 text-[11px] text-gray-500">
                                Dapatkan Chat ID Anda dari <strong>@userinfobot</strong> di Telegram, lalu pastikan sudah klik <strong>Start</strong> di bot Finansia.
                            </p>
                            @error('telegram_chat_id')
                                <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                            @enderror
                        </div>
                    </form>

                    @if(auth()->user()->telegram_chat_id)
                        <div class="flex flex-wrap items-center gap-2 pt-1">
                            <form method="POST" action="{{ route('profile.telegram.test') }}">
                                @csrf
                                <button type="submit" class="px-4 py-2 rounded-md text-xs font-bold uppercase tracking-widest bg-indigo-50 text-indigo-700 border border-indigo-200 hover:bg-indigo-100 transition">
                                    Kirim Pesan Tes
                                </button>
                            </form>

                            <form method="POST" action="{{ route('profile.telegram.toggle') }}">
                                @csrf
                                @method('PATCH')
                                <button type="submit" class="px-4 py-2 rounded-md text-xs font-bold uppercase tracking-widest border transition {{ auth()->user()->telegram_notifications_enabled ? 'bg-emerald-50 text-emerald-700 border-emerald-200 hover:bg-emerald-100' : 'bg-gray-100 text-gray-700 border-gray-200 hover:bg-gray-200' }}">
                                    {{ auth()->user()->telegram_notifications_enabled ? 'Pengingat & Digest: Aktif' : 'Pengingat & Digest: Nonaktif' }}
                                </button>
                            </form>

                            <form method="POST" action="{{ route('profile.telegram.unlink') }}" onsubmit="return confirm('Putuskan koneksi Telegram?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="px-4 py-2 rounded-md text-xs font-bold uppercase tracking-widest bg-rose-50 text-rose-700 border border-rose-200 hover:bg-rose-100 transition">
                                    Putuskan Koneksi
                                </button>
                            </form>
                        </div>
                    @else
                        <div class="pt-2 border-t border-gray-100 space-y-2">
                            <p class="text-[11px] text-gray-500">Atau tautkan otomatis menggunakan kode:</p>
                            @if(auth()->user()->telegram_link_code)
                                <div class="p-3 rounded-lg bg-gray-50 border border-gray-200 text-xs space-y-1">
                                    <p class="text-gray-600">Kirim perintah berikut ke <strong>@{{ config('services.telegram.bot_username') }}</strong>:</p>
                                    <p class="font-mono font-bold text-indigo-700 text-sm">/link {{ auth()->user()->telegram_link_code }}</p>
                                </div>
                            @endif
                            <form method="POST" action="{{ route('profile.telegram.code') }}">
                                @csrf
                                <button type="submit" class="inline-flex items-center gap-2 px-3 py-1.5 bg-slate-100 hover:bg-slate-200 text-slate-700 border border-slate-300 text-xs font-bold uppercase tracking-wider rounded-md transition">
                                    Buat Kode Tautan (/link)
                                </button>
                            </form>
                        </div>
                    @endif
                </div>
            </div>

            <div class="p-4 sm:p-8 bg-white shadow sm:rounded-lg">
                <div class="max-w-xl space-y-4">
                    <div>
                        <h3 class="text-lg font-medium text-gray-900">Backup & Restore Full Data (JSON)</h3>
                        <p class="text-sm text-gray-600 mt-1">
                            Unduh salinan lengkap data keuangan Anda atau pulihkan dari file backup JSON dengan preview aman.
                        </p>
                    </div>

                    @if(session('backup_status'))
                        <div class="p-3 rounded-lg bg-emerald-50 border border-emerald-200 text-xs font-semibold text-emerald-800">
                            {{ session('backup_status') }}
                        </div>
                    @endif

                    @if(session('backup_error'))
                        <div class="p-3 rounded-lg bg-rose-50 border border-rose-200 text-xs font-semibold text-rose-800">
                            {{ session('backup_error') }}
                        </div>
                    @endif

                    <div>
                        <a href="{{ route('profile.backup') }}"
                           class="inline-flex items-center gap-2 px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold uppercase tracking-widest rounded-md transition">
                            Download Backup JSON
                        </a>
                    </div>

                    <form method="POST" action="{{ route('profile.backup.preview') }}" enctype="multipart/form-data" class="pt-3 border-t border-gray-100 space-y-2.5">
                        @csrf
                        <label class="block text-xs font-bold text-gray-700">Pulihkan dari File Backup (.json)</label>
                        <div class="flex flex-wrap items-center gap-2">
                            <input type="file" name="backup_file" accept=".json,application/json" required class="text-xs text-gray-600">
                            <button type="submit" class="px-3.5 py-2 bg-gray-800 hover:bg-gray-900 text-white text-xs font-bold uppercase tracking-wider rounded-md transition">
                                Preview Restore
                            </button>
                        </div>
                    </form>

                    @if(session('backup_restore_summary'))
                        @php $bs = session('backup_restore_summary'); @endphp
                        <div class="p-4 rounded-xl bg-amber-50 border border-amber-200 space-y-3">
                            <p class="text-xs font-bold text-amber-900">Dry-Run Preview Backup (Exported: {{ $bs['exported_at'] ?? '-' }})</p>
                            <div class="grid grid-cols-2 sm:grid-cols-4 gap-2 text-xs text-amber-900">
                                <div>Rekening: <strong>{{ $bs['savings'] ?? 0 }}</strong></div>
                                <div>Kategori: <strong>{{ $bs['categories'] ?? 0 }}</strong></div>
                                <div>Smart Rules: <strong>{{ $bs['category_rules'] ?? 0 }}</strong></div>
                                <div>Transaksi: <strong>{{ $bs['transactions'] ?? 0 }}</strong></div>
                                <div>Aset: <strong>{{ $bs['assets'] ?? 0 }}</strong></div>
                                <div>Hutang: <strong>{{ $bs['debts'] ?? 0 }}</strong></div>
                                <div>Kartu Kredit: <strong>{{ $bs['credit_cards'] ?? 0 }}</strong></div>
                            </div>
                            <form method="POST" action="{{ route('profile.backup.restore') }}">
                                @csrf
                                <button type="submit" class="px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold uppercase tracking-widest rounded-md transition">
                                    Konfirmasi Pulihkan Data
                                </button>
                            </form>
                        </div>
                    @endif
                </div>
            </div>

            <div class="p-4 sm:p-8 bg-white shadow sm:rounded-lg">
                <div class="max-w-xl space-y-3">
                    <div class="flex items-center justify-between gap-2">
                        <div>
                            <h3 class="text-lg font-medium text-gray-900">Kunci PIN Cepat (PWA / Perangkat Ini)</h3>
                            <p class="text-sm text-gray-600">Tambahkan PIN 4–6 digit untuk mengunci tampilan Finansia saat dibuka di HP atau browser ini.</p>
                        </div>
                        <span id="pin-status-badge" class="px-2.5 py-1 rounded-full text-xs font-bold bg-gray-100 text-gray-600">Nonaktif</span>
                    </div>

                    <div class="flex flex-wrap items-center gap-2">
                        <input type="password" id="profile-pin-input" inputmode="numeric" maxlength="6" placeholder="PIN baru (4-6 digit)"
                               class="px-3 py-2 text-xs rounded-md border border-gray-300 w-44">
                        <button type="button" onclick="saveQuickPin()" class="px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold uppercase tracking-widest rounded-md transition">
                            Simpan PIN
                        </button>
                        <button type="button" id="btn-lock-now" onclick="lockAppWithPin()" class="hidden px-4 py-2 bg-amber-500 hover:bg-amber-600 text-white text-xs font-bold uppercase tracking-widest rounded-md transition">
                            Kunci Sekarang
                        </button>
                        <button type="button" id="btn-remove-pin" onclick="removeQuickPin()" class="hidden px-4 py-2 bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 text-xs font-bold uppercase tracking-widest rounded-md transition">
                            Hapus PIN
                        </button>
                    </div>
                    <p id="pin-feedback" class="hidden text-xs font-semibold text-indigo-700"></p>
                </div>
            </div>

            <div class="p-4 sm:p-8 bg-white shadow sm:rounded-lg">
                <div class="max-w-xl">
                    @include('profile.partials.delete-user-form')
                </div>
            </div>
        </div>
    </div>
</x-app-layout>

<style>
    #ai-chat-messages::-webkit-scrollbar,
    #ai-chatbot-window .overflow-y-auto::-webkit-scrollbar {
        width: 5px;
    }
    #ai-chat-messages::-webkit-scrollbar-track,
    #ai-chatbot-window .overflow-y-auto::-webkit-scrollbar-track {
        background: transparent;
    }
    #ai-chat-messages::-webkit-scrollbar-thumb,
    #ai-chatbot-window .overflow-y-auto::-webkit-scrollbar-thumb {
        background-color: rgba(148, 163, 184, 0.45);
        border-radius: 9999px;
    }
    html.dark #ai-chatbot-input {
        background-color: transparent !important;
        border-color: transparent !important;
    }
    #ai-chatbot-window[data-expanded="true"] #ai-chat-messages > *,
    #ai-chatbot-window[data-expanded="true"] #ai-chatbot-form,
    #ai-chatbot-window[data-expanded="true"] #ai-quick-mode-bar {
        max-width: 100%;
        width: 100%;
    }
    #ai-chatbot-window[data-expanded="true"] .ai-bot-bubble,
    #ai-chatbot-window[data-expanded="true"] .ai-stream-body {
        max-width: 90%;
    }
</style>

<div id="ai-chatbot-container" class="fixed bottom-4 sm:bottom-6 right-3 sm:right-6 z-50 flex flex-col items-end font-sans max-w-[calc(100vw-24px)]">

    <!-- Chat Window Card -->
    <div id="ai-chatbot-window" 
         class="hidden w-[calc(100vw-24px)] sm:w-[440px] max-w-[92vw] max-h-[85vh] sm:max-h-[680px] bg-white dark:bg-slate-900 rounded-2xl shadow-2xl border border-slate-200 dark:border-slate-700/80 overflow-hidden flex flex-col transition-all duration-300 transform origin-bottom-right">
        
        <!-- Chat Header -->
        <div class="bg-slate-900 dark:bg-slate-950 px-4 py-3 flex items-center justify-between text-white select-none border-b border-white/10">
            <div class="flex items-center gap-2.5 min-w-0">
                <!-- Bot Avatar Icon -->
                <div class="relative w-9 h-9 rounded-xl bg-indigo-600/90 flex items-center justify-center flex-shrink-0 ring-1 ring-white/15">
                    <svg class="w-5 h-5 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9.813 15.904L9 18.75l-.813-2.846a4.5 4.5 0 00-3.09-3.09L2.25 12l2.846-.813a4.5 4.5 0 003.09-3.09L9 5.25l.813 2.846a4.5 4.5 0 003.09 3.09L15.75 12l-2.846.813a4.5 4.5 0 00-3.09 3.09zM18.259 8.715L18 9.75l-.259-1.035a3.375 3.375 0 00-2.455-2.456L14.25 6l1.036-.259a3.375 3.375 0 002.455-2.456L18 2.25l.259 1.035a3.375 3.375 0 002.456 2.456L21.75 6l-1.035.259a3.375 3.375 0 00-2.456 2.456z" />
                    </svg>
                    <span class="absolute -bottom-0.5 -right-0.5 w-2.5 h-2.5 bg-emerald-400 border-2 border-slate-900 rounded-full"></span>
                </div>
                <div class="min-w-0">
                    <div class="flex items-center gap-1.5">
                        <h3 class="font-bold text-sm tracking-tight text-white leading-tight truncate">Finansia Copilot</h3>
                        <span class="px-1.5 py-0.5 rounded bg-indigo-500/25 border border-indigo-400/30 text-[9px] font-bold uppercase tracking-wider text-indigo-200">AI</span>
                    </div>
                    <p class="text-[11px] text-slate-400 truncate mt-0.5">
                        Catat, OCR struk & konsultasi keuangan
                    </p>
                </div>
            </div>

            <!-- Header Actions -->
            <div class="flex items-center gap-0.5 shrink-0">
                <button type="button" 
                        onclick="toggleVoiceMode()" 
                        id="ai-voice-mode-btn"
                        class="inline-flex items-center gap-1 text-slate-300 hover:text-white px-2 py-1.5 rounded-lg hover:bg-white/10 transition-colors text-xs font-semibold"
                        title="Mode Ngobrol Suara (Voice & Transcriptor)">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" class="w-4 h-4">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 18.75a6 6 0 006-6v-1.5m-6 7.5a6 6 0 01-6-6v-1.5m6 7.5v3.75m-3.75 0h7.5M12 15.75a3 3 0 01-3-3V4.5a3 3 0 116 0v8.25a3 3 0 01-3 3z" />
                    </svg>
                    <span class="hidden sm:inline text-[11px]">Ngobrol</span>
                </button>
                <button type="button" 
                        onclick="toggleAiHistoryDrawer()" 
                        id="ai-history-btn"
                        class="inline-flex items-center gap-1 text-slate-300 hover:text-white px-2 py-1.5 rounded-lg hover:bg-white/10 transition-colors text-xs font-semibold"
                        title="Riwayat Chat & Memori Konteks">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" class="w-4 h-4">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                    <span class="hidden sm:inline text-[11px]">Riwayat</span>
                </button>
                <button type="button" 
                        onclick="toggleAiExpand()" 
                        id="ai-expand-btn"
                        class="inline-flex text-slate-300 hover:text-white p-1.5 rounded-lg hover:bg-white/10 transition-colors"
                        title="Perluas / Perkecil Panel">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 3.75v4.5m0-4.5h4.5m-4.5 0L9 9M3.75 20.25v-4.5m0 4.5h4.5m-4.5 0L9 15M20.25 3.75h-4.5m4.5 0v4.5m0-4.5L15 9m5.25 11.25h-4.5m4.5 0v-4.5m0 4.5L15 15" />
                    </svg>
                </button>
                <button type="button" 
                        onclick="resetAiChat()" 
                        class="text-slate-300 hover:text-white p-1.5 rounded-lg hover:bg-white/10 transition-colors"
                        title="Percakapan baru / Reset">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M16.023 9.348h4.992v-.001M2.985 19.644v-4.992m0 0h4.992m-4.993 0 3.181 3.183a8.25 8.25 0 0 0 13.803-3.7M4.031 9.865a8.25 8.25 0 0 1 13.803-3.7l3.181 3.182m0-4.991v4.99" />
                    </svg>
                </button>
                <button type="button" 
                        onclick="toggleAiChatbot()" 
                        class="text-slate-300 hover:text-white p-1.5 rounded-lg hover:bg-white/10 transition-colors"
                        title="Tutup">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor" class="w-4 h-4">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 8.25l-7.5 7.5-7.5-7.5" />
                    </svg>
                </button>
            </div>
        </div>

        <!-- Quick Mode Bar -->
        <div id="ai-quick-mode-bar" class="px-3.5 py-2 bg-white dark:bg-slate-900 border-b border-slate-100 dark:border-slate-800 flex items-center gap-1.5 overflow-x-auto no-scrollbar shrink-0">
            <button type="button" onclick="quickFillInput('Cek kesehatan keuangan saya bulan ini dan kasih saran hematnya')"
                    class="px-2.5 py-1 rounded-lg text-[11px] font-semibold bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-200 hover:bg-indigo-50 hover:text-indigo-700 dark:hover:bg-indigo-950/60 border border-slate-200/80 dark:border-slate-700 whitespace-nowrap transition">
                🩺 Cek Kesehatan
            </button>
            <button type="button" onclick="quickFillInput('Saya boros di mana bulan ini dan gimana strategi hematnya?')"
                    class="px-2.5 py-1 rounded-lg text-[11px] font-semibold bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-200 hover:bg-indigo-50 hover:text-indigo-700 dark:hover:bg-indigo-950/60 border border-slate-200/80 dark:border-slate-700 whitespace-nowrap transition">
                💡 Analisis Boros
            </button>
            <button type="button" onclick="quickFillInput('Beli kopi 25rb pake BCA')"
                    class="px-2.5 py-1 rounded-lg text-[11px] font-semibold bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-200 hover:bg-indigo-50 hover:text-indigo-700 dark:hover:bg-indigo-950/60 border border-slate-200/80 dark:border-slate-700 whitespace-nowrap transition">
                💸 Catat Cepat
            </button>
            <button type="button" onclick="quickFillInput('Atur anggaran makan 1.5jt bulan ini')"
                    class="px-2.5 py-1 rounded-lg text-[11px] font-semibold bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-200 hover:bg-indigo-50 hover:text-indigo-700 dark:hover:bg-indigo-950/60 border border-slate-200/80 dark:border-slate-700 whitespace-nowrap transition">
                🎯 Atur Budget
            </button>
            <button type="button" onclick="quickFillInput('Buatkan rencana rakit PC budget 15jt selama 3 bulan')"
                    class="px-2.5 py-1 rounded-lg text-[11px] font-semibold bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-200 hover:bg-indigo-50 hover:text-indigo-700 dark:hover:bg-indigo-950/60 border border-slate-200/80 dark:border-slate-700 whitespace-nowrap transition">
                🗓️ Buat Rencana AI
            </button>
        </div>

        <!-- Body Wrapper (Sidebar + Main Chat Area in Full-Screen) -->
        <div id="ai-chatbot-body" class="flex-1 flex flex-col min-h-0 overflow-hidden">

        <!-- History & Memory Drawer / Full-Screen Left Sidebar -->
        <div id="ai-history-drawer" class="hidden bg-white dark:bg-slate-900 border-b border-slate-200 dark:border-slate-700 px-3.5 py-3 max-h-72 overflow-y-auto shrink-0">
            <div id="ai-history-grid" class="max-w-3xl mx-auto grid grid-cols-1 md:grid-cols-2 gap-3.5">
                <div id="ai-sessions-section" class="flex flex-col min-h-0">
                    <div class="flex items-center justify-between gap-2 mb-2 shrink-0">
                        <span class="text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">💬 Riwayat Percakapan</span>
                        <button type="button" onclick="resetAiChat()"
                                class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white text-[11px] font-bold shadow-2xs transition">
                            <span>+</span>
                            <span>Chat Baru</span>
                        </button>
                    </div>
                    <div id="ai-sessions-list" class="space-y-1.5 max-h-44 overflow-y-auto pr-1 text-xs">
                        <p class="text-slate-400 italic text-[11px]">Memuat riwayat...</p>
                    </div>
                </div>
                <div id="ai-memories-section" class="flex flex-col min-h-0">
                    <div class="flex items-center justify-between mb-2 shrink-0">
                        <span class="text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">📌 Memori Konteks AI</span>
                    </div>
                    <div class="flex gap-1.5 mb-2 shrink-0">
                        <input id="ai-memory-input" type="text" placeholder="Contoh: Sulfah = beli emas 5 gram"
                               class="flex-1 min-w-0 px-2.5 py-1.5 text-xs rounded-lg border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-slate-800 dark:text-slate-100 focus:outline-none focus:ring-1 focus:ring-indigo-500">
                        <button type="button" onclick="addCustomMemoryFromInput()"
                                class="px-2.5 py-1.5 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white text-[11px] font-bold shrink-0 transition">Simpan</button>
                    </div>
                    <div id="ai-memories-list" class="space-y-1.5 max-h-32 overflow-y-auto pr-1 text-xs">
                        <p class="text-slate-400 italic text-[11px]">Belum ada catatan memori.</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Main Chat Column -->
        <div id="ai-chat-main" class="flex-1 flex flex-col min-w-0 min-h-0 overflow-hidden">

        <!-- Chat Messages Container -->
        <div id="ai-chat-messages" class="p-4 space-y-3.5 bg-slate-50/80 dark:bg-slate-950/70 flex-1 max-h-[54vh] sm:max-h-[470px] min-h-[300px] overflow-y-auto scroll-smooth">
            
            <!-- Greeting Message -->
            <div class="flex justify-start gap-2.5 items-start">
                <div class="w-7 h-7 rounded-lg bg-indigo-600 text-white flex items-center justify-center flex-shrink-0 shadow-xs mt-0.5">
                    <svg class="w-4 h-4 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9.813 15.904L9 18.75l-.813-2.846a4.5 4.5 0 00-3.09-3.09L2.25 12l2.846-.813a4.5 4.5 0 003.09-3.09L9 5.25l.813 2.846a4.5 4.5 0 003.09 3.09L15.75 12l-2.846.813a4.5 4.5 0 00-3.09 3.09z" />
                    </svg>
                </div>
                <div class="bg-white dark:bg-slate-800/90 text-slate-800 dark:text-slate-100 text-sm px-4 py-3 rounded-2xl rounded-tl-xs max-w-[88%] leading-relaxed border border-slate-200/80 dark:border-slate-700 shadow-2xs space-y-1">
                    <p class="font-bold text-slate-900 dark:text-white text-[13px]">Halo! Mau catat atau cek apa hari ini?</p>
                    <p class="text-xs text-slate-500 dark:text-slate-400 leading-relaxed">
                        Ketik transaksi, atur pos anggaran, upload foto struk/M-Banking, atau tanya kondisi keuangan Anda.
                    </p>
                </div>
            </div>

            <!-- Quick Suggestions (Hidden once conversation starts) -->
            <div id="ai-quick-suggestions" class="space-y-1.5 pt-1">
                <p class="text-[10px] font-bold text-slate-400 uppercase tracking-wider px-1">Contoh Cepat</p>
                <div class="grid grid-cols-1 gap-1.5 text-xs text-slate-700 dark:text-slate-200">
                    <button type="button" 
                            class="text-left bg-white dark:bg-slate-800/80 hover:bg-indigo-50/70 dark:hover:bg-slate-800 border border-slate-200/80 dark:border-slate-700 hover:border-indigo-300 dark:hover:border-indigo-500 px-3 py-2 rounded-xl transition group flex items-center justify-between gap-2" 
                            onclick="quickFillInput(this.dataset.prompt)" 
                            data-prompt="Atur anggaran bayar kos 1.5jt dan sedekah 200rb">
                        <span class="truncate">🎯 Atur anggaran bayar kos 1.5jt & sedekah 200rb</span>
                        <span class="text-indigo-600 dark:text-indigo-400 text-[10px] font-bold opacity-0 group-hover:opacity-100 transition-opacity shrink-0">Pakai →</span>
                    </button>
                    <button type="button" 
                            class="text-left bg-white dark:bg-slate-800/80 hover:bg-indigo-50/70 dark:hover:bg-slate-800 border border-slate-200/80 dark:border-slate-700 hover:border-indigo-300 dark:hover:border-indigo-500 px-3 py-2 rounded-xl transition group flex items-center justify-between gap-2" 
                            onclick="quickFillInput(this.dataset.prompt)" 
                            data-prompt="Beli kopi 25k dan bensin 30k pake BCA">
                        <span class="truncate">☕ Beli kopi 25k & bensin 30k pake BCA</span>
                        <span class="text-indigo-600 dark:text-indigo-400 text-[10px] font-bold opacity-0 group-hover:opacity-100 transition-opacity shrink-0">Pakai →</span>
                    </button>
                    <button type="button" 
                            class="text-left bg-white dark:bg-slate-800/80 hover:bg-indigo-50/70 dark:hover:bg-slate-800 border border-slate-200/80 dark:border-slate-700 hover:border-indigo-300 dark:hover:border-indigo-500 px-3 py-2 rounded-xl transition group flex items-center justify-between gap-2" 
                            onclick="quickFillInput(this.dataset.prompt)" 
                            data-prompt="Bulan ini jajan makan udah habis berapa?">
                        <span class="truncate">📊 Bulan ini jajan makan udah habis berapa?</span>
                        <span class="text-indigo-600 dark:text-indigo-400 text-[10px] font-bold opacity-0 group-hover:opacity-100 transition-opacity shrink-0">Pakai →</span>
                    </button>
                    <button type="button" 
                            class="text-left bg-indigo-50/70 dark:bg-indigo-950/40 hover:bg-indigo-100/70 dark:hover:bg-indigo-950/70 border border-indigo-200/80 dark:border-indigo-500/30 px-3 py-2 rounded-xl transition group flex items-center justify-between gap-2" 
                            onclick="quickFillInput(this.dataset.prompt)" 
                            data-prompt="Cek kesehatan keuangan saya bulan ini dan kasih saran hematnya">
                        <span class="truncate font-semibold text-indigo-900 dark:text-indigo-200">🩺 Cek kesehatan keuangan & saran bulan ini</span>
                        <span class="text-indigo-600 dark:text-indigo-400 text-[10px] font-bold opacity-0 group-hover:opacity-100 transition-opacity shrink-0">Tanya →</span>
                    </button>
                </div>
            </div>

        </div>

        <!-- Voice Conversation & Live Transcriptor Panel (Mode Ngobrol) -->
        <div id="ai-voice-panel" class="hidden bg-slate-900 text-white px-4 py-4 border-t border-slate-800 shrink-0">
            <div class="max-w-2xl mx-auto flex flex-col items-center text-center space-y-3">
                <div class="w-full flex items-center justify-between text-[11px]">
                    <span class="inline-flex items-center gap-1.5 font-bold text-indigo-300">
                        <span id="ai-voice-status-dot" class="w-2 h-2 rounded-full bg-emerald-400"></span>
                        <span id="ai-voice-status-text">Mode Ngobrol Aktif • Siap Mendengarkan</span>
                    </span>
                    <div class="flex items-center gap-2">
                        <button type="button" onclick="toggleAiTts()" id="ai-tts-toggle-btn"
                                class="px-2 py-0.5 rounded-lg bg-white/10 hover:bg-white/20 text-[10px] font-semibold transition">
                            🔊 Suara AI: ON
                        </button>
                        <button type="button" onclick="toggleVoiceMode()" class="text-slate-400 hover:text-white text-xs font-bold px-1.5">
                            ✕
                        </button>
                    </div>
                </div>

                <!-- Live Transcriptor Display -->
                <div id="ai-voice-transcript-box" class="w-full min-h-[44px] max-h-24 overflow-y-auto bg-slate-800/80 border border-slate-700 rounded-xl px-3.5 py-2 text-xs text-slate-200 italic flex items-center justify-center">
                    <span id="ai-voice-transcript">Tekan & tahan tombol mikrofon di bawah untuk mulai berbicara...</span>
                </div>

                <!-- Push-to-Talk Big Button -->
                <div class="flex items-center gap-2.5">
                    <button type="button"
                            id="ai-ptt-hold-btn"
                            onmousedown="startPushToTalk(true)"
                            onmouseup="stopPushToTalk(true)"
                            onmouseleave="stopPushToTalk(true)"
                            ontouchstart="event.preventDefault(); startPushToTalk(true);"
                            ontouchend="event.preventDefault(); stopPushToTalk(true);"
                            class="select-none px-5 py-2.5 rounded-full bg-emerald-600 hover:bg-emerald-500 text-white font-bold text-xs shadow-lg flex items-center gap-2 transition-all active:scale-95">
                        <span>🎙️</span>
                        <span id="ai-ptt-label">Tekan & Tahan untuk Bicara</span>
                    </button>

                    <button type="button"
                            onclick="stopAiSpeech()"
                            class="px-3 py-2.5 rounded-full bg-slate-800 hover:bg-slate-700 border border-slate-700 text-slate-200 text-xs font-semibold transition"
                            title="Hentikan suara AI">
                        ⏹️ Stop
                    </button>
                </div>
            </div>
        </div>

        <!-- Chat Input Form -->
        <div class="p-3 bg-white dark:bg-slate-900 border-t border-slate-100 dark:border-slate-800">
            <form id="ai-chatbot-form" onsubmit="handleAiChatSubmit(event)" class="relative flex items-end gap-1.5 bg-slate-100/80 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-2xl p-1.5 focus-within:border-indigo-500 focus-within:bg-white dark:focus-within:bg-slate-800 focus-within:ring-2 focus-within:ring-indigo-500/15 transition-all">
                <input type="file"
                       id="ai-image-input"
                       accept="image/png,image/jpeg,image/webp"
                       class="hidden"
                       onchange="handleAiImageSelect(this)">
                <button type="button"
                        onclick="document.getElementById('ai-image-input').click()"
                        class="w-8 h-8 text-slate-500 dark:text-slate-400 hover:text-indigo-600 dark:hover:text-indigo-400 hover:bg-indigo-50 dark:hover:bg-slate-700 rounded-xl transition-all flex items-center justify-center flex-shrink-0"
                        title="Upload Screenshot M-Banking / Foto Struk / Slip Gaji (OCR)">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" class="w-4 h-4">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6.827 6.175A2.31 2.31 0 015.186 7.23c-.38.054-.757.112-1.134.175C2.999 7.58 2.25 8.507 2.25 9.574V18a2.25 2.25 0 002.25 2.25h15A2.25 2.25 0 0021.75 18V9.574c0-1.067-.75-1.994-1.802-2.169a47.865 47.865 0 00-1.134-.175 2.31 2.31 0 01-1.64-1.055l-.822-1.316a2.192 2.192 0 00-1.736-1.039 48.774 48.774 0 00-5.232 0 2.192 2.192 0 00-1.736 1.039l-.821 1.316z" />
                        <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 12.75a4.5 4.5 0 11-9 0 4.5 4.5 0 019 0zM18.75 10.5h.008v.008h-.008V10.5z" />
                    </svg>
                </button>

                <!-- Push-to-Text Mic Button -->
                <button type="button"
                        id="ai-mic-btn"
                        onclick="togglePushToText()"
                        class="w-8 h-8 text-slate-500 dark:text-slate-400 hover:text-rose-600 dark:hover:text-rose-400 hover:bg-rose-50 dark:hover:bg-slate-700 rounded-xl transition-all flex items-center justify-center flex-shrink-0"
                        title="Push to Text (Dikte Suara ke Teks)">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" class="w-4 h-4">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 18.75a6 6 0 006-6v-1.5m-6 7.5a6 6 0 01-6-6v-1.5m6 7.5v3.75m-3.75 0h7.5M12 15.75a3 3 0 01-3-3V4.5a3 3 0 116 0v8.25a3 3 0 01-3 3z" />
                    </svg>
                </button>

                <textarea 
                       id="ai-chatbot-input" 
                       rows="1"
                       placeholder="Ketik pesan atau upload struk/M-Banking..." 
                       class="flex-1 !bg-transparent !border-0 focus:ring-0 px-1.5 py-1.5 text-sm text-slate-800 dark:text-slate-100 outline-none placeholder:text-slate-400 resize-none max-h-32 min-h-[36px] leading-relaxed scroll-smooth"></textarea>
                
                <button type="submit" 
                        id="ai-chatbot-send-btn"
                        class="w-8 h-8 text-white bg-indigo-600 hover:bg-indigo-700 rounded-xl transition-all flex items-center justify-center flex-shrink-0 disabled:opacity-40 shadow-xs active:scale-95"
                        title="Kirim pesan (Enter)">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor" class="w-4 h-4">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 12 3.269 3.125A59.769 59.769 0 0 1 21.485 12 59.768 59.768 0 0 1 3.27 20.875L5.999 12Zm0 0h7.5" />
                    </svg>
                </button>
                <button type="button"
                        id="ai-chatbot-cancel-btn"
                        onclick="cancelAiChatRequest()"
                        class="hidden w-8 h-8 text-white bg-rose-600 hover:bg-rose-700 rounded-xl transition-all flex items-center justify-center flex-shrink-0 shadow-xs active:scale-95"
                        title="Batalkan proses AI">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" class="w-3.5 h-3.5">
                        <rect x="6" y="6" width="12" height="12" rx="2" />
                    </svg>
                </button>
            </form>
            <div class="flex items-center justify-between px-2 mt-1.5 text-[10px] text-slate-400 select-none">
                <span><kbd class="px-1 py-0.5 bg-slate-100 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded text-[9px] font-sans text-slate-500">Enter</kbd> kirim</span>
                <span><kbd class="px-1 py-0.5 bg-slate-100 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded text-[9px] font-sans text-slate-500">Shift</kbd>+<kbd class="px-1 py-0.5 bg-slate-100 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded text-[9px] font-sans text-slate-500">Enter</kbd> baris baru</span>
            </div>
        </div>

        </div><!-- End #ai-chat-main -->
        </div><!-- End #ai-chatbot-body -->

    </div>

    <!-- Floating Trigger Button -->
    <button id="ai-chatbot-trigger" 
            type="button"
            onclick="toggleAiChatbot()" 
            class="bg-slate-900 hover:bg-slate-800 text-white px-4 py-2.5 rounded-full shadow-xl hover:scale-105 active:scale-95 transition-all duration-200 flex items-center gap-2.5 group border border-indigo-500/40 ring-1 ring-white/10">
        <div class="relative w-7 h-7 rounded-full bg-indigo-600 flex items-center justify-center flex-shrink-0">
            <svg class="w-4 h-4 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M9.813 15.904L9 18.75l-.813-2.846a4.5 4.5 0 00-3.09-3.09L2.25 12l2.846-.813a4.5 4.5 0 003.09-3.09L9 5.25l.813 2.846a4.5 4.5 0 003.09 3.09L15.75 12l-2.846.813a4.5 4.5 0 00-3.09 3.09z" />
            </svg>
            <span class="absolute -top-0.5 -right-0.5 w-2.5 h-2.5 bg-emerald-400 border-2 border-slate-900 rounded-full animate-pulse"></span>
        </div>
        <span class="text-xs sm:text-sm font-bold tracking-tight">Finansia AI</span>
    </button>

</div>

<script>
    window.aiPendingTransactions = window.aiPendingTransactions || {};
    window.aiPendingBudgets = window.aiPendingBudgets || {};
    window.aiCurrentSessionId = window.aiCurrentSessionId || null;
    window.aiHistoryLoaded = window.aiHistoryLoaded || false;
    window.aiChatAbortController = null;

    function setAiProcessingState(isProcessing) {
        const input = document.getElementById('ai-chatbot-input');
        const sendBtn = document.getElementById('ai-chatbot-send-btn');
        const cancelBtn = document.getElementById('ai-chatbot-cancel-btn');
        if (input) input.disabled = isProcessing;
        if (sendBtn) {
            sendBtn.disabled = isProcessing;
            sendBtn.classList.toggle('hidden', isProcessing);
        }
        if (cancelBtn) {
            cancelBtn.classList.toggle('hidden', !isProcessing);
        }
        if (!isProcessing && input) {
            input.focus();
        }
    }

    function cancelAiChatRequest() {
        if (window.aiChatAbortController) {
            window.aiChatAbortController.abort();
            window.aiChatAbortController = null;
        }
    }

    document.addEventListener('DOMContentLoaded', function() {
        initChatInputEvents();
    });

    function toggleAiHistoryDrawer() {
        const drawer = document.getElementById('ai-history-drawer');
        if (!drawer) return;
        drawer.classList.toggle('hidden');
        if (!window.aiHistoryLoaded) {
            loadAiChatSessions();
        }
    }

    window.aiSessionsCache = window.aiSessionsCache || [];

    async function loadAiChatSessions(sessionId = null) {
        try {
            const url = sessionId ? `/ai-chat/sessions?session_id=${sessionId}` : '/ai-chat/sessions';
            const res = await fetch(url, {
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
            });
            if (!res.ok) return;
            const data = await res.json();
            window.aiHistoryLoaded = true;
            window.aiCurrentSessionId = data.active_session_id || null;
            window.aiSessionsCache = Array.isArray(data.sessions) ? data.sessions : [];

            renderSessionsList(window.aiSessionsCache);
            renderMemoriesList(data.memories || []);

            if (Array.isArray(data.messages) && data.messages.length > 0) {
                renderRestoredMessages(data.messages);
            }
        } catch (e) {
            // Silent fallback if offline
        }
    }

    async function refreshAiSessionsSidebar(sessionId = null) {
        try {
            const targetId = sessionId || window.aiCurrentSessionId;
            const url = targetId ? `/ai-chat/sessions?session_id=${targetId}` : '/ai-chat/sessions';
            const res = await fetch(url, {
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
            });
            if (!res.ok) return;
            const data = await res.json();
            window.aiHistoryLoaded = true;
            if (targetId) {
                window.aiCurrentSessionId = Number(targetId);
            } else if (data.active_session_id) {
                window.aiCurrentSessionId = Number(data.active_session_id);
            }
            window.aiSessionsCache = Array.isArray(data.sessions) ? data.sessions : [];
            renderSessionsList(window.aiSessionsCache);
            renderMemoriesList(data.memories || []);
        } catch (_) {}
    }

    function upsertActiveSessionInSidebar(sessionId, title = null) {
        if (!sessionId) return;
        const idNum = Number(sessionId);
        window.aiCurrentSessionId = idNum;
        const list = Array.isArray(window.aiSessionsCache) ? [...window.aiSessionsCache] : [];
        const existingIdx = list.findIndex(s => Number(s.id) === idNum);
        const cleanTitle = (title && String(title).trim()) ? String(title).trim() : 'Percakapan Baru';

        if (existingIdx >= 0) {
            const updated = {
                ...list[existingIdx],
                title: title ? cleanTitle : (list[existingIdx].title || cleanTitle),
                updated_at: new Date().toISOString(),
            };
            list.splice(existingIdx, 1);
            list.unshift(updated);
        } else {
            list.unshift({
                id: idNum,
                title: cleanTitle,
                channel: 'web',
                updated_at: new Date().toISOString(),
            });
        }
        window.aiSessionsCache = list;
        renderSessionsList(list);
    }

    function renderRestoredMessages(messages) {
        const container = document.getElementById('ai-chat-messages');
        if (!container) return;

        document.getElementById('ai-quick-suggestions')?.classList.add('hidden');
        // Hapus pesan lama kecuali greeting pertama
        const children = Array.from(container.children);
        children.forEach((el, idx) => {
            if (idx > 1) el.remove();
        });

        window.aiChatHistory = [];
        messages.forEach(msg => {
            window.aiChatHistory.push({ role: msg.role, content: msg.content });
            if (msg.role === 'user') {
                appendUserBubble(msg.content, container);
            } else {
                renderBotTextReply(msg.content, container);
            }
        });
        container.scrollTop = container.scrollHeight;
    }

    function appendUserBubble(userText, container) {
        const userBubble = document.createElement('div');
        userBubble.className = 'flex justify-end items-end gap-1.5 animate-fade-in group';
        const formattedUserText = escapeHtml(userText).replace(/\n/g, '<br>');
        userBubble.innerHTML = `
            <button type="button" onclick="saveFactToMemory(${JSON.stringify(userText).replace(/"/g, '&quot;')})"
                    class="opacity-0 group-hover:opacity-100 text-[10px] px-2 py-1 rounded-lg bg-slate-200 dark:bg-slate-800 text-slate-600 dark:text-slate-300 hover:bg-indigo-100 hover:text-indigo-700 transition mb-1 shrink-0"
                    title="Simpan kalimat ini ke Memori Konteks AI">
                📌 Ingat
            </button>
            <div class="bg-[#234066] text-white text-sm font-medium px-4 py-2.5 rounded-2xl rounded-tr-xs max-w-[85%] shadow-xs leading-relaxed whitespace-pre-line break-words">
                ${formattedUserText}
            </div>
        `;
        container.appendChild(userBubble);
    }

    function formatSessionDateLabel(isoString) {
        if (!isoString) return '';
        const d = new Date(isoString);
        if (Number.isNaN(d.getTime())) return '';
        const now = new Date();
        const sameDay = d.toDateString() === now.toDateString();
        if (sameDay) {
            return d.toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' });
        }
        return d.toLocaleDateString('id-ID', { day: '2-digit', month: 'short' });
    }

    function renderSessionsList(sessions) {
        const listEl = document.getElementById('ai-sessions-list');
        if (!listEl) return;
        if (!sessions.length) {
            listEl.innerHTML = '<p class="text-slate-400 italic text-[11px] py-2">Belum ada riwayat sesi.</p>';
            return;
        }
        listEl.innerHTML = sessions.map(s => {
            const active = Number(s.id) === Number(window.aiCurrentSessionId);
            const timeLabel = formatSessionDateLabel(s.updated_at || s.created_at);
            const icon = s.channel === 'telegram' ? '✈️' : '💬';
            const cardCls = active
                ? 'bg-indigo-50 dark:bg-indigo-950/70 border border-indigo-300 dark:border-indigo-700/80 text-indigo-950 dark:text-indigo-100 shadow-2xs ring-1 ring-indigo-500/20'
                : 'bg-slate-50/80 dark:bg-slate-800/60 border border-slate-200/70 dark:border-slate-700/60 text-slate-700 dark:text-slate-200 hover:bg-slate-100 dark:hover:bg-slate-800';
            return `
                <div data-session-id="${s.id}" ${active ? 'data-active="true"' : ''}
                     onclick="switchAiSession(${s.id})"
                     class="group relative flex items-center gap-2 px-2.5 py-2 rounded-xl cursor-pointer transition ${cardCls}">
                    <span class="shrink-0 flex items-center justify-center">
                        ${active
                            ? '<span class="w-2 h-2 rounded-full bg-indigo-600 dark:bg-indigo-400 ring-2 ring-indigo-200 dark:ring-indigo-800"></span>'
                            : `<span class="text-[12px] leading-none">${icon}</span>`
                        }
                    </span>
                    <div class="flex-1 min-w-0">
                        <div class="truncate text-xs ${active ? 'font-bold text-indigo-900 dark:text-indigo-100' : 'font-medium'}">
                            ${escapeHtml(s.title || 'Percakapan Baru')}
                        </div>
                        ${timeLabel ? `<div class="text-[10px] ${active ? 'text-indigo-600/80 dark:text-indigo-300/80' : 'text-slate-400 dark:text-slate-500'} truncate">${s.channel === 'telegram' ? 'Telegram • ' : ''}${timeLabel}</div>` : ''}
                    </div>
                    ${active ? '<span class="px-1.5 py-0.5 rounded-md bg-indigo-600 text-white text-[9px] font-bold uppercase tracking-wide shrink-0">Aktif</span>' : ''}
                    <button type="button"
                            onclick="event.stopPropagation(); deleteAiSession(${s.id})"
                            class="${active ? 'opacity-70 hover:opacity-100' : 'opacity-60 sm:opacity-0 sm:group-hover:opacity-100'} text-slate-400 hover:text-rose-500 p-1 rounded-md hover:bg-rose-50 dark:hover:bg-rose-950/40 transition shrink-0"
                            title="Hapus sesi">✕</button>
                </div>
            `;
        }).join('');

        const activeEl = listEl.querySelector('[data-active="true"]');
        if (activeEl) {
            activeEl.scrollIntoView({ block: 'nearest' });
        }
    }

    function renderMemoriesList(memories) {
        const listEl = document.getElementById('ai-memories-list');
        if (!listEl) return;
        if (!memories.length) {
            listEl.innerHTML = '<p class="text-slate-400 italic text-[11px]">Belum ada catatan memori.</p>';
            return;
        }
        listEl.innerHTML = memories.map(m => `
            <div class="flex items-start justify-between gap-1.5 px-2.5 py-1.5 rounded-lg bg-white dark:bg-slate-800 text-slate-700 dark:text-slate-200 border border-slate-200/70 dark:border-slate-700">
                <span class="flex-1 leading-snug">${escapeHtml(m.fact)}</span>
                <button type="button" onclick="deleteAiMemory(${m.id})" class="text-slate-400 hover:text-rose-500 shrink-0" title="Hapus memori">✕</button>
            </div>
        `).join('');
    }

    async function switchAiSession(sessionId) {
        await loadAiChatSessions(sessionId);
    }

    async function deleteAiSession(sessionId) {
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
        await fetch(`/ai-chat/sessions/${sessionId}`, {
            method: 'DELETE',
            headers: { 'X-CSRF-TOKEN': csrfToken, 'Accept': 'application/json' },
        });
        if (Number(window.aiCurrentSessionId) === Number(sessionId)) {
            window.aiCurrentSessionId = null;
            window.aiChatHistory = [];
        }
        await loadAiChatSessions();
    }

    async function saveFactToMemory(fact) {
        const clean = (fact || '').trim();
        if (!clean) return;
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
        const res = await fetch('/ai-chat/memories', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': csrfToken,
            },
            body: JSON.stringify({ fact: clean, session_id: window.aiCurrentSessionId }),
        });
        if (res.ok) {
            await loadAiChatSessions(window.aiCurrentSessionId);
            document.getElementById('ai-history-drawer')?.classList.remove('hidden');
        }
    }

    function addCustomMemoryFromInput() {
        const input = document.getElementById('ai-memory-input');
        if (!input || !input.value.trim()) return;
        const val = input.value.trim();
        input.value = '';
        saveFactToMemory(val);
    }

    async function deleteAiMemory(memoryId) {
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
        await fetch(`/ai-chat/memories/${memoryId}`, {
            method: 'DELETE',
            headers: { 'X-CSRF-TOKEN': csrfToken, 'Accept': 'application/json' },
        });
        await loadAiChatSessions(window.aiCurrentSessionId);
    }

    function initChatInputEvents() {
        const input = document.getElementById('ai-chatbot-input');
        if (!input) return;

        // Auto expand textarea height on typing
        input.addEventListener('input', function() {
            this.style.height = 'auto';
            this.style.height = Math.min(this.scrollHeight, 128) + 'px';
        });

        // Enter untuk kirim pesan, Shift+Enter untuk baris baru
        input.addEventListener('keydown', function(e) {
            if (e.key === 'Enter' && !e.shiftKey) {
                e.preventDefault();
                handleAiChatSubmit(e);
            }
        });
    }

    function toggleAiExpand() {
        const container = document.getElementById('ai-chatbot-container');
        const win = document.getElementById('ai-chatbot-window');
        const body = document.getElementById('ai-chatbot-body');
        const drawer = document.getElementById('ai-history-drawer');
        const drawerGrid = document.getElementById('ai-history-grid');
        const sessionsSection = document.getElementById('ai-sessions-section');
        const memoriesSection = document.getElementById('ai-memories-section');
        const sessionsList = document.getElementById('ai-sessions-list');
        const memoriesList = document.getElementById('ai-memories-list');
        const msgBox = document.getElementById('ai-chat-messages');
        const expandBtn = document.getElementById('ai-expand-btn');
        if (!win || !container) return;

        const isExpanded = win.dataset.expanded === 'true';
        if (isExpanded) {
            container.className = 'fixed bottom-4 sm:bottom-6 right-3 sm:right-6 z-50 flex flex-col items-end font-sans max-w-[calc(100vw-24px)]';
            win.className = 'w-[calc(100vw-24px)] sm:w-[440px] max-w-[92vw] max-h-[85vh] sm:max-h-[680px] bg-white dark:bg-slate-900 rounded-2xl shadow-2xl border border-slate-200 dark:border-slate-700/80 overflow-hidden flex flex-col transition-all duration-300 transform origin-bottom-right';
            if (body) body.className = 'flex-1 flex flex-col min-h-0 overflow-hidden';
            if (drawer) {
                drawer.className = 'hidden bg-white dark:bg-slate-900 border-b border-slate-200 dark:border-slate-700 px-3.5 py-3 max-h-72 overflow-y-auto shrink-0';
            }
            if (drawerGrid) drawerGrid.className = 'max-w-3xl mx-auto grid grid-cols-1 md:grid-cols-2 gap-3.5';
            if (sessionsSection) sessionsSection.className = 'flex flex-col min-h-0';
            if (memoriesSection) memoriesSection.className = 'flex flex-col min-h-0';
            if (sessionsList) sessionsList.className = 'space-y-1.5 max-h-44 overflow-y-auto pr-1 text-xs';
            if (memoriesList) memoriesList.className = 'space-y-1.5 max-h-32 overflow-y-auto pr-1 text-xs';
            if (msgBox) {
                msgBox.className = 'p-3.5 sm:p-4 space-y-3 sm:space-y-3.5 bg-slate-50/70 dark:bg-slate-950/60 flex-1 max-h-[54vh] sm:max-h-[470px] min-h-[300px] overflow-y-auto scroll-smooth';
            }
            if (expandBtn) expandBtn.title = 'Layar Penuh (Full-Screen)';
            win.dataset.expanded = 'false';
        } else {
            container.className = 'fixed inset-0 z-[70] flex flex-col font-sans w-screen h-screen max-w-none';
            win.className = 'w-full h-full max-w-none max-h-none bg-white dark:bg-slate-900 rounded-none shadow-2xl border-0 overflow-hidden flex flex-col transition-all duration-200';
            if (body) body.className = 'flex-1 flex flex-col md:flex-row min-h-0 overflow-hidden';
            if (drawer) {
                drawer.className = 'w-full md:w-72 lg:w-80 md:h-full max-h-64 md:max-h-none bg-white dark:bg-slate-900 border-b md:border-b-0 md:border-r border-slate-200 dark:border-slate-800 p-3.5 flex flex-col overflow-hidden shrink-0';
            }
            if (drawerGrid) drawerGrid.className = 'flex-1 flex flex-col gap-3 min-h-0 overflow-hidden';
            if (sessionsSection) sessionsSection.className = 'flex-1 flex flex-col min-h-0';
            if (memoriesSection) memoriesSection.className = 'shrink-0 pt-3 border-t border-slate-200/80 dark:border-slate-800 flex flex-col';
            if (sessionsList) sessionsList.className = 'flex-1 min-h-0 overflow-y-auto space-y-1.5 pr-1 text-xs';
            if (memoriesList) memoriesList.className = 'space-y-1.5 max-h-32 overflow-y-auto pr-1 text-xs';
            if (msgBox) {
                msgBox.className = 'p-4 sm:p-6 space-y-4 bg-slate-50/70 dark:bg-slate-950/60 flex-1 overflow-y-auto scroll-smooth w-full';
            }
            if (expandBtn) expandBtn.title = 'Perkecil Panel (Esc)';
            win.dataset.expanded = 'true';
            if (!window.aiHistoryLoaded) {
                loadAiChatSessions();
            }
        }
    }

    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            const win = document.getElementById('ai-chatbot-window');
            if (win && win.dataset.expanded === 'true' && !win.classList.contains('hidden')) {
                toggleAiExpand();
            }
        }
    });

    function toggleAiChatbot() {
        const chatWindow = document.getElementById('ai-chatbot-window');
        const triggerBtn = document.getElementById('ai-chatbot-trigger');

        if (!chatWindow || !triggerBtn) return;

        if (chatWindow.classList.contains('hidden')) {
            chatWindow.classList.remove('hidden');
            triggerBtn.classList.add('hidden');
            if (!window.aiHistoryLoaded) {
                loadAiChatSessions();
            }
            const input = document.getElementById('ai-chatbot-input');
            if (input) {
                input.focus();
                input.style.height = 'auto';
                input.style.height = Math.min(input.scrollHeight, 128) + 'px';
            }
        } else {
            chatWindow.classList.add('hidden');
            triggerBtn.classList.remove('hidden');
        }
    }

    function quickFillInput(text) {
        const input = document.getElementById('ai-chatbot-input');
        if (input) {
            input.value = text.replace(/^["'\s]+|["'\s]+$/g, '');
            input.style.height = 'auto';
            input.style.height = Math.min(input.scrollHeight, 128) + 'px';
            input.focus();
        }
    }

    async function resetAiChat() {
        const container = document.getElementById('ai-chat-messages');
        if (!container) return;

        window.aiChatHistory = [];
        try {
            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
            const res = await fetch('/ai-chat/sessions', {
                method: 'POST',
                headers: { 'X-CSRF-TOKEN': csrfToken, 'Accept': 'application/json' },
            });
            if (res.ok) {
                const data = await res.json();
                window.aiCurrentSessionId = data.session?.id || null;
                if (window.aiCurrentSessionId) {
                    upsertActiveSessionInSidebar(window.aiCurrentSessionId, data.session?.title || 'Percakapan Baru');
                    refreshAiSessionsSidebar(window.aiCurrentSessionId);
                }
            }
        } catch (_) {
            window.aiCurrentSessionId = null;
        }

        container.innerHTML = `
            <!-- Greeting Message -->
            <div class="flex justify-start gap-2.5 items-start">
                <div class="w-7 h-7 rounded-lg bg-indigo-600 text-white flex items-center justify-center flex-shrink-0 shadow-xs mt-0.5">
                    <svg class="w-4 h-4 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9.813 15.904L9 18.75l-.813-2.846a4.5 4.5 0 00-3.09-3.09L2.25 12l2.846-.813a4.5 4.5 0 003.09-3.09L9 5.25l.813 2.846a4.5 4.5 0 003.09 3.09L15.75 12l-2.846.813a4.5 4.5 0 00-3.09 3.09z" />
                    </svg>
                </div>
                <div class="bg-white text-gray-800 text-sm px-4 py-3 rounded-2xl rounded-tl-xs max-w-[88%] leading-relaxed border border-gray-200/70 shadow-xs space-y-1">
                    <p class="font-bold text-gray-900">Halo! Ada yang ingin dicatat hari ini? 😊</p>
                    <p class="text-xs text-gray-500 leading-relaxed">
                        Anda bisa catat transaksi harian atau atur anggaran bulanan secara santai (bisa beberapa sekaligus).
                    </p>
                </div>
            </div>

            <!-- Quick Suggestions -->
            <div id="ai-quick-suggestions" class="space-y-1.5 pt-1">
                <p class="text-[10px] font-bold text-gray-400 uppercase tracking-wider px-1">💡 Contoh Cepat</p>
                <div class="grid grid-cols-1 gap-1.5 text-xs text-slate-700">
                    <button type="button" 
                            class="text-left bg-white hover:bg-blue-50/80 border border-gray-200/80 hover:border-blue-300 px-3 py-2 rounded-xl transition shadow-2xs group flex items-center justify-between" 
                            onclick="quickFillInput(this.dataset.prompt)" 
                            data-prompt="Atur anggaran bayar kos 1.5jt dan sedekah 200rb">
                        <span class="truncate">🎯 Atur anggaran bayar kos 1.5jt & sedekah 200rb</span>
                        <span class="text-blue-600 text-[10px] font-bold opacity-0 group-hover:opacity-100 transition-opacity">Pakai →</span>
                    </button>
                    <button type="button" 
                            class="text-left bg-white hover:bg-blue-50/80 border border-gray-200/80 hover:border-blue-300 px-3 py-2 rounded-xl transition shadow-2xs group flex items-center justify-between" 
                            onclick="quickFillInput(this.dataset.prompt)" 
                            data-prompt="Beli kopi 25k dan bensin 30k pake BCA">
                        <span class="truncate">☕ Beli kopi 25k & bensin 30k pake BCA</span>
                        <span class="text-blue-600 text-[10px] font-bold opacity-0 group-hover:opacity-100 transition-opacity">Pakai →</span>
                    </button>
                    <button type="button" 
                            class="text-left bg-white hover:bg-blue-50/80 border border-gray-200/80 hover:border-blue-300 px-3 py-2 rounded-xl transition shadow-2xs group flex items-center justify-between" 
                            onclick="quickFillInput(this.dataset.prompt)" 
                            data-prompt="Bulan ini jajan makan udah habis berapa?">
                        <span class="truncate">📊 Bulan ini jajan makan udah habis berapa?</span>
                        <span class="text-blue-600 text-[10px] font-bold opacity-0 group-hover:opacity-100 transition-opacity">Pakai →</span>
                    </button>
                    <button type="button" 
                            class="text-left bg-indigo-50/60 hover:bg-indigo-100/70 border border-indigo-200/80 hover:border-indigo-300 px-3 py-2 rounded-xl transition shadow-2xs group flex items-center justify-between" 
                            onclick="quickFillInput(this.dataset.prompt)" 
                            data-prompt="Cek kesehatan keuangan saya bulan ini dan kasih saran hematnya">
                        <span class="truncate font-medium text-indigo-900">🩺 Cek kesehatan keuangan & saran bulan ini</span>
                        <span class="text-indigo-600 text-[10px] font-bold opacity-0 group-hover:opacity-100 transition-opacity">Tanya →</span>
                    </button>
                </div>
            </div>
        `;

        window.aiPendingTransactions = {};
        window.aiPendingBudgets = {};
        window.aiChatHistory = [];
        const input = document.getElementById('ai-chatbot-input');
        if (input) {
            input.value = '';
            input.focus();
        }
    }

    async function handleAiChatSubmit(e) {
        if (e && e.preventDefault) e.preventDefault();
        const input = document.getElementById('ai-chatbot-input');
        const sendBtn = document.getElementById('ai-chatbot-send-btn');
        const messageContainer = document.getElementById('ai-chat-messages');

        if (!input || !input.value.trim() || !messageContainer) return;

        const userText = input.value.trim();

        // Sembunyikan saran cepat ketika percakapan sudah dimulai agar ruang chat lega
        document.getElementById('ai-quick-suggestions')?.classList.add('hidden');

        const userBubble = document.createElement('div');
        userBubble.className = 'flex justify-end animate-fade-in';
        const formattedUserText = escapeHtml(userText).replace(/\n/g, '<br>');
        userBubble.innerHTML = `
            <div class="bg-[#234066] text-white text-sm font-medium px-4 py-2.5 rounded-2xl rounded-tr-xs max-w-[85%] shadow-xs leading-relaxed whitespace-pre-line break-words">
                ${formattedUserText}
            </div>
        `;
        messageContainer.appendChild(userBubble);
        input.value = '';
        input.style.height = 'auto';
        setAiProcessingState(true);
        messageContainer.scrollTop = messageContainer.scrollHeight;

        const loadingId = 'ai-loading-' + Date.now();
        const loadingEl = document.createElement('div');
        loadingEl.id = loadingId;
        loadingEl.className = 'flex items-center gap-2 text-xs text-gray-400 p-2 italic';
        loadingEl.innerHTML = `
            <span class="inline-block w-2 h-2 rounded-full bg-indigo-500 animate-bounce"></span>
            <span class="inline-block w-2 h-2 rounded-full bg-indigo-500 animate-bounce [animation-delay:0.2s]"></span>
            <span class="inline-block w-2 h-2 rounded-full bg-indigo-500 animate-bounce [animation-delay:0.4s]"></span>
            <span class="ai-loading-status">Asisten AI sedang memproses...</span>
            <button type="button" onclick="cancelAiChatRequest()" class="ml-auto not-italic px-2 py-0.5 rounded-md bg-rose-50 dark:bg-rose-950/60 text-rose-600 dark:text-rose-300 border border-rose-200 dark:border-rose-800 hover:bg-rose-100 text-[11px] font-semibold transition">
                Batalkan
            </button>
        `;
        messageContainer.appendChild(loadingEl);
        messageContainer.scrollTop = messageContainer.scrollHeight;

        let streamBubbleEl = null;
        let streamContentEl = null;
        let streamedText = '';

        const ensureStreamBubble = () => {
            document.getElementById(loadingId)?.remove();
            if (!streamBubbleEl) {
                streamBubbleEl = document.createElement('div');
                streamBubbleEl.className = 'flex justify-start gap-2.5 items-start animate-fade-in';
                streamBubbleEl.innerHTML = `
                    <div class="w-7 h-7 rounded-lg bg-indigo-600 text-white flex items-center justify-center flex-shrink-0 shadow-xs mt-0.5">
                        <svg class="w-4 h-4 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9.813 15.904L9 18.75l-.813-2.846a4.5 4.5 0 00-3.09-3.09L2.25 12l2.846-.813a4.5 4.5 0 003.09-3.09L9 5.25l.813 2.846a4.5 4.5 0 003.09 3.09L15.75 12l-2.846.813a4.5 4.5 0 00-3.09 3.09z" />
                        </svg>
                    </div>
                    <div class="ai-stream-body bg-white dark:bg-slate-800 text-gray-800 dark:text-slate-100 text-sm px-4 py-3 rounded-2xl rounded-tl-xs max-w-[88%] border border-gray-200/70 dark:border-slate-700 shadow-xs leading-relaxed break-words space-y-1.5"></div>
                `;
                streamContentEl = streamBubbleEl.querySelector('.ai-stream-body');
                messageContainer.appendChild(streamBubbleEl);
            }
        };

        try {
            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
            window.aiChatHistory = window.aiChatHistory || [];
            const historyPayload = window.aiChatHistory
                .slice(-10)
                .filter(item => item && item.role && typeof item.content === 'string' && item.content.trim() !== '')
                .map(item => ({
                    role: item.role,
                    content: item.content.slice(0, 8000)
                }));

            window.aiChatAbortController = new AbortController();

            const response = await fetch('/ai-chat/stream', {
                method: 'POST',
                signal: window.aiChatAbortController.signal,
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'text/event-stream, application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-TOKEN': csrfToken || ''
                },
                body: JSON.stringify({
                    message: userText,
                    session_id: window.aiCurrentSessionId,
                    history: historyPayload
                })
            });

            const contentType = response.headers.get('content-type') || '';
            if (response.redirected || contentType.includes('text/html')) {
                document.getElementById(loadingId)?.remove();
                renderBotTextReply('Sesi login Anda telah berakhir atau permintaan dialihkan. Silakan muat ulang halaman dan coba lagi.', messageContainer);
            } else if (!response.ok) {
                document.getElementById(loadingId)?.remove();
                const errData = await response.json().catch(() => ({}));
                renderBotTextReply(errData.reply || errData.message || 'Maaf, terjadi kendala saat memproses permintaan. Coba ulangi kembali ya.', messageContainer);
            } else if (!response.body) {
                document.getElementById(loadingId)?.remove();
                const resData = await response.json();
                renderBotTextReply(resData.reply || 'Pesan Anda telah diterima.', messageContainer);
            } else {
                const reader = response.body.getReader();
                const decoder = new TextDecoder();
                let buffer = '';
                let finalPayload = null;

                const processSseEvent = (rawBlock) => {
                    const lines = rawBlock.split('\n');
                    let eventName = 'message';
                    let dataLines = [];
                    for (const line of lines) {
                        if (line.startsWith('event:')) {
                            eventName = line.slice(6).trim();
                        } else if (line.startsWith('data:')) {
                            dataLines.push(line.slice(5).trim());
                        }
                    }
                    if (!dataLines.length) return;
                    let payload = {};
                    try {
                        payload = JSON.parse(dataLines.join('\n'));
                    } catch (_) {
                        return;
                    }

                    if (eventName === 'status' && payload.message) {
                        const statusSpan = document.querySelector(`#${loadingId} .ai-loading-status`);
                        if (statusSpan) statusSpan.textContent = payload.message;
                    } else if (eventName === 'delta' && payload.text) {
                        ensureStreamBubble();
                        streamedText += payload.text;
                        if (streamContentEl) {
                            streamContentEl.innerHTML = formatChatText(streamedText);
                        }
                        messageContainer.scrollTop = messageContainer.scrollHeight;
                    } else if (eventName === 'done') {
                        finalPayload = payload;
                    } else if (eventName === 'error') {
                        document.getElementById(loadingId)?.remove();
                        renderBotTextReply(payload.message || 'Terjadi kendala saat memproses AI.', messageContainer);
                    }
                };

                while (true) {
                    const { value, done } = await reader.read();
                    if (done) break;
                    buffer += decoder.decode(value, { stream: true });
                    const blocks = buffer.split('\n\n');
                    buffer = blocks.pop() || '';
                    for (const block of blocks) {
                        if (block.trim()) processSseEvent(block);
                    }
                }
                if (buffer.trim()) processSseEvent(buffer);

                document.getElementById(loadingId)?.remove();

                if (finalPayload) {
                    if (finalPayload.session_id) {
                        upsertActiveSessionInSidebar(
                            finalPayload.session_id,
                            finalPayload.session_title || userText.slice(0, 60)
                        );
                        refreshAiSessionsSidebar(finalPayload.session_id);
                    }
                    const finalReply = finalPayload.reply || streamedText || 'Pesan Anda telah diterima.';
                    window.aiChatHistory.push({ role: 'user', content: userText });
                    window.aiChatHistory.push({ role: 'assistant', content: finalReply });

                    if (finalPayload.intent === 'RECORD_FUTURE_PLAN' && finalPayload.data) {
                        streamBubbleEl?.remove();
                        renderFuturePlanConfirmationCard(finalPayload.data, finalReply, messageContainer);
                    } else if (finalPayload.intent === 'RECORD_BUDGET' && finalPayload.data) {
                        streamBubbleEl?.remove();
                        renderBudgetConfirmationCard(finalPayload.data, finalReply, messageContainer, finalPayload.is_multiple);
                    } else if (finalPayload.intent === 'RECORD_TRANSACTION' && finalPayload.data) {
                        streamBubbleEl?.remove();
                        renderConfirmationCard(finalPayload.data, finalReply, messageContainer, finalPayload.is_multiple);
                    } else if (streamBubbleEl && streamContentEl) {
                        streamContentEl.innerHTML = formatChatText(finalReply);
                    } else {
                        renderBotTextReply(finalReply, messageContainer);
                    }

                    if (window.aiVoiceMode && window.aiTtsEnabled && finalReply) {
                        speakAiText(finalReply);
                    }
                }
            }

            window.aiChatAbortController = null;
            setAiProcessingState(false);
        } catch (err) {
            window.aiChatAbortController = null;
            document.getElementById(loadingId)?.remove();
            setAiProcessingState(false);

            if (err && err.name === 'AbortError') {
                if (streamBubbleEl && streamContentEl && streamedText.trim() !== '') {
                    streamContentEl.innerHTML = formatChatText(streamedText + '\n\n_⛔ Permintaan dibatalkan._');
                } else {
                    streamBubbleEl?.remove();
                    renderBotTextReply('⛔ Permintaan dibatalkan.', messageContainer);
                }
                refreshAiSessionsSidebar();
            } else {
                renderBotTextReply('Koneksi terputus. Silakan periksa jaringan Anda.', messageContainer);
            }
        }

        messageContainer.scrollTop = messageContainer.scrollHeight;
    }

    // ==========================================
    // 1. CONFIRMATION FOR TRANSACTIONS
    // ==========================================
    function renderConfirmationCard(data, replyText, container, isMultiple) {
        if (replyText) {
            renderBotTextReply(replyText, container);
        }

        const items = data.items || (data.amount ? [data] : []);

        // Jika multiple transactions
        if (isMultiple || items.length > 1) {
            renderMultipleTransactionsCard(data, container);
            return;
        }

        // Single transaction card
        const singleData = items[0] || data;
        const cardId = 'card-tx-' + Date.now();
        window.aiPendingTransactions[cardId] = singleData;

        const isExpense = singleData.type !== 'Cash In';
        const cardEl = document.createElement('div');
        cardEl.id = cardId;
        cardEl.className = 'bg-white border border-gray-200 rounded-2xl p-4 shadow-sm space-y-3';

        let savingsOptions = '';
        if (data.available_savings && data.available_savings.length > 0) {
            savingsOptions = data.available_savings.map(s => {
                const balFormatted = s.balance_formatted || ('Rp ' + Number(s.balance || 0).toLocaleString('id-ID'));
                return `<option value="${s.id}" data-balance="${s.balance || 0}" ${s.id === singleData.savings_id ? 'selected' : ''}>${escapeHtml(s.name)} (Saldo: ${balFormatted})</option>`;
            }).join('');
        } else {
            const initialBalFormatted = singleData.saving_balance_formatted || ('Rp ' + Number(singleData.saving_balance || 0).toLocaleString('id-ID'));
            savingsOptions = `<option value="${singleData.savings_id}" data-balance="${singleData.saving_balance || 0}" selected>${escapeHtml(singleData.account_name)} (Saldo: ${initialBalFormatted})</option>`;
        }

        let categoryOptions = '';
        if (data.available_categories && data.available_categories.length > 0) {
            categoryOptions = data.available_categories.map(c => 
                `<option value="${c.id}" ${c.id === singleData.category_id ? 'selected' : ''}>${escapeHtml(c.name)}</option>`
            ).join('');
        } else {
            categoryOptions = `<option value="${singleData.category_id}" selected>${escapeHtml(singleData.category_name)}</option>`;
        }

        let budgetOptions = '<option value="">-- Tanpa Pos Anggaran --</option>';
        if (isExpense && data.available_budget_items && data.available_budget_items.length > 0) {
            budgetOptions += data.available_budget_items.map(b => {
                const remFmt = 'Rp ' + Number(b.remaining || 0).toLocaleString('id-ID');
                return `<option value="${b.id}" ${b.id === singleData.budget_item_id ? 'selected' : ''}>🎯 ${escapeHtml(b.name)} (Sisa: ${remFmt})</option>`;
            }).join('');
        }

        const selectedSaving = (data.available_savings || []).find(s => s.id === singleData.savings_id);
        const currentBal = selectedSaving ? Number(selectedSaving.balance) : Number(singleData.saving_balance || 0);
        const isInsufficient = isExpense && currentBal < Number(singleData.amount);

        cardEl.innerHTML = `
            <div class="space-y-2 text-sm">
                <div class="flex items-center justify-between pb-1 border-b border-gray-100">
                    <span class="text-xs font-bold uppercase tracking-wider text-gray-500">Draft Transaksi</span>
                    <span class="px-2 py-0.5 text-[10px] font-bold rounded-md ${isExpense ? 'bg-rose-50 text-rose-700' : 'bg-emerald-50 text-emerald-700'}">${escapeHtml(singleData.type_label || singleData.type)}</span>
                </div>
                <div class="flex items-center">
                    <span class="w-24 text-gray-900 font-bold">Deskripsi:</span>
                    <input type="text" id="input-desc-${cardId}" value="${escapeHtml(singleData.description || '')}" 
                           placeholder="Deskripsi..."
                           class="flex-1 text-sm text-gray-800 font-semibold bg-gray-50 border border-gray-200 rounded-lg py-1 px-2.5 outline-none focus:ring-1 focus:ring-[#234066] focus:border-[#234066]" />
                </div>
                <div class="flex items-center">
                    <span class="w-24 text-gray-900 font-bold">Nominal:</span>
                    <span class="text-gray-900 font-bold text-base text-[#234066]">${escapeHtml(singleData.amount_formatted)}</span>
                </div>
                <div class="flex items-center">
                    <span class="w-24 text-gray-900 font-bold">Rekening:</span>
                    <select id="select-saving-${cardId}" 
                            class="flex-1 text-xs text-gray-800 font-semibold bg-gray-50 border border-gray-200 rounded-lg py-1.5 px-2 outline-none focus:ring-1 focus:ring-[#234066]">
                        ${savingsOptions}
                    </select>
                </div>
                <div class="flex items-center">
                    <span class="w-24 text-gray-900 font-bold">Kategori:</span>
                    <select id="select-category-${cardId}" 
                            class="flex-1 text-xs text-gray-800 font-medium bg-gray-50 border border-gray-200 rounded-lg py-1.5 px-2 outline-none focus:ring-1 focus:ring-[#234066]">
                        ${categoryOptions}
                    </select>
                </div>
                ${isExpense && data.available_budget_items && data.available_budget_items.length > 0 ? `
                <div class="flex items-center">
                    <span class="w-24 text-gray-900 font-bold">Anggaran:</span>
                    <select id="select-budget-${cardId}"
                            class="flex-1 text-xs text-gray-800 font-medium bg-gray-50 border border-gray-200 rounded-lg py-1.5 px-2 outline-none focus:ring-1 focus:ring-[#234066]">
                        ${budgetOptions}
                    </select>
                </div>` : ''}
                <div class="flex items-center">
                    <span class="w-24 text-gray-900 font-bold">Tanggal:</span>
                    <span class="text-gray-800 text-xs">${escapeHtml(singleData.date_formatted || singleData.date)}</span>
                </div>
            </div>

            <div id="balance-warning-${cardId}" class="${isInsufficient ? 'flex' : 'hidden'} items-start gap-2 p-2 bg-rose-50 border border-rose-200 rounded-xl text-xs text-rose-700 font-medium">
                <span id="balance-warning-text-${cardId}">Saldo rekening ini (Rp ${currentBal.toLocaleString('id-ID')}) tidak mencukupi untuk transaksi sebesar ${escapeHtml(singleData.amount_formatted)}.</span>
            </div>

            <hr class="border-gray-200 my-2">

            <div id="actions-${cardId}" class="flex items-center gap-2 pt-1">
                <button type="button" 
                        onclick="cancelTransaction('${cardId}')"
                        class="px-3.5 py-2 bg-gray-100 hover:bg-gray-200 text-gray-600 hover:text-gray-800 text-xs font-semibold rounded-xl transition-all">
                    Batal
                </button>
                <button type="button" 
                        id="btn-confirm-${cardId}"
                        onclick="confirmAndSaveTransaction('${cardId}')"
                        ${isInsufficient ? 'disabled' : ''}
                        class="flex-1 px-4 py-2.5 bg-[#234066] hover:bg-[#1a304e] text-white text-xs font-bold rounded-xl shadow-sm transition-all text-center flex items-center justify-center gap-1.5 ${isInsufficient ? 'opacity-50 cursor-not-allowed' : 'hover:scale-[1.01] active:scale-[0.99]'}">
                    <span>✓ Konfirmasi & Simpan</span>
                </button>
            </div>
        `;
        container.appendChild(cardEl);

        setTimeout(() => {
            const selSaving = document.getElementById('select-saving-' + cardId);
            if (selSaving) {
                selSaving.addEventListener('change', function() {
                    const selectedOpt = this.options[this.selectedIndex];
                    const optBal = parseFloat(selectedOpt.getAttribute('data-balance') || '0');
                    const warnEl = document.getElementById('balance-warning-' + cardId);
                    const warnTextEl = document.getElementById('balance-warning-text-' + cardId);
                    const btnConf = document.getElementById('btn-confirm-' + cardId);

                    if (isExpense && optBal < parseFloat(singleData.amount)) {
                        if (warnEl) warnEl.classList.remove('hidden');
                        if (warnEl) warnEl.classList.add('flex');
                        if (warnTextEl) warnTextEl.textContent = `Saldo rekening ini (Rp ${optBal.toLocaleString('id-ID')}) tidak mencukupi untuk transaksi sebesar ${singleData.amount_formatted}.`;
                        if (btnConf) {
                            btnConf.disabled = true;
                            btnConf.classList.add('opacity-50', 'cursor-not-allowed');
                        }
                    } else {
                        if (warnEl) {
                            warnEl.classList.add('hidden');
                            warnEl.classList.remove('flex');
                        }
                        if (btnConf) {
                            btnConf.disabled = false;
                            btnConf.classList.remove('opacity-50', 'cursor-not-allowed');
                        }
                    }
                });
            }
        }, 50);
    }

    // Render Multiple Transactions Card
    function renderMultipleTransactionsCard(data, container) {
        const cardId = 'card-multi-tx-' + Date.now();
        window.aiPendingTransactions[cardId] = data;

        const cardEl = document.createElement('div');
        cardEl.id = cardId;
        cardEl.className = 'bg-white border border-gray-200 rounded-2xl p-4 shadow-sm space-y-3';

        let itemsHtml = '';
        data.items.forEach((item, idx) => {
            const isExpense = item.type !== 'Cash In';
            itemsHtml += `
                <div class="p-2.5 bg-gray-50 border border-gray-100 rounded-xl space-y-1 text-xs">
                    <div class="flex items-center justify-between">
                        <span class="font-bold text-gray-800">#${idx + 1} ${escapeHtml(item.description)}</span>
                        <span class="font-extrabold ${isExpense ? 'text-red-600' : 'text-emerald-600'}">${escapeHtml(item.amount_formatted)}</span>
                    </div>
                    <div class="flex items-center justify-between text-[11px] text-gray-500">
                        <span>💳 ${escapeHtml(item.account_name)}</span>
                        <span>🏷️ ${escapeHtml(item.category_name)}${item.budget_item_name ? ' • 🎯 ' + escapeHtml(item.budget_item_name) : ''}</span>
                    </div>
                </div>
            `;
        });

        cardEl.innerHTML = `
            <div class="space-y-2.5">
                <div class="flex items-center justify-between pb-1.5 border-b border-gray-100">
                    <div class="flex items-center gap-1.5">
                        <span class="text-sm font-bold text-gray-800">📝 Draft ${data.items.length} Transaksi</span>
                    </div>
                    <span class="text-xs font-extrabold text-[#234066]">${escapeHtml(data.total_amount_formatted)}</span>
                </div>

                <div class="space-y-1.5 max-h-48 overflow-y-auto pr-1">
                    ${itemsHtml}
                </div>

                <hr class="border-gray-200 my-2">

                <div id="actions-${cardId}" class="flex items-center gap-2 pt-1">
                    <button type="button" 
                            onclick="cancelTransaction('${cardId}')"
                            class="px-3.5 py-2 bg-gray-100 hover:bg-gray-200 text-gray-600 hover:text-gray-800 text-xs font-semibold rounded-xl transition-all">
                        Batal
                    </button>
                    <button type="button" 
                            onclick="confirmAndSaveMultipleTransactions('${cardId}')"
                            class="flex-1 px-4 py-2.5 bg-[#234066] hover:bg-[#1a304e] text-white text-xs font-bold rounded-xl shadow-sm transition-all text-center flex items-center justify-center gap-1.5 hover:scale-[1.01] active:scale-[0.99]">
                        <span>✓ Simpan Semua (${data.items.length} Transaksi)</span>
                    </button>
                </div>
            </div>
        `;

        container.appendChild(cardEl);
    }

    async function confirmAndSaveMultipleTransactions(cardId) {
        const data = window.aiPendingTransactions[cardId];
        const actionsContainer = document.getElementById('actions-' + cardId);

        if (!data || !data.items) {
            alert('Data transaksi tidak ditemukan.');
            return;
        }

        if (actionsContainer) {
            actionsContainer.innerHTML = `
                <div class="w-full text-center py-2 bg-blue-50 border border-blue-200 rounded-xl text-xs font-semibold text-[#234066] flex items-center justify-center gap-2">
                    <span class="inline-block w-3.5 h-3.5 rounded-full border-2 border-[#234066] border-t-transparent animate-spin"></span>
                    <span>Menyimpan ${data.items.length} transaksi...</span>
                </div>
            `;
        }

        const payload = {
            items: data.items.map(it => ({
                savings_id: it.savings_id,
                category_id: it.category_id,
                budget_item_id: it.budget_item_id || null,
                type: it.type,
                amount: it.amount,
                description: it.description,
                transaction_date: it.date
            }))
        };

        try {
            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
            const response = await fetch('/ai-chat/save', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken || ''
                },
                body: JSON.stringify(payload)
            });

            const resData = await response.json();
            const messageContainer = document.getElementById('ai-chat-messages');

            if (response.ok) {
                delete window.aiPendingTransactions[cardId];
                if (actionsContainer) {
                    actionsContainer.innerHTML = `
                        <div class="w-full text-center py-2 bg-emerald-50 border border-emerald-200 rounded-xl text-xs font-bold text-emerald-700 flex items-center justify-center gap-1.5">
                            <span>✓ Berhasil! ${data.items.length} transaksi telah disimpan</span>
                        </div>
                    `;
                }
                renderBotSuccessReply(`<strong>Berhasil!</strong> Sebanyak <strong>${data.items.length} transaksi</strong> telah berhasil dicatat ke saldo rekening Anda.`, messageContainer);
            } else {
                if (actionsContainer) {
                    actionsContainer.innerHTML = `
                        <div class="w-full text-center py-2 bg-rose-50 border border-rose-200 rounded-xl text-xs font-bold text-rose-700">
                            ✕ Gagal: ${escapeHtml(resData.message || 'Terjadi kesalahan')}
                        </div>
                    `;
                }
            }
        } catch (e) {
            alert('Terjadi kesalahan jaringan.');
        }

        const messageContainer = document.getElementById('ai-chat-messages');
        messageContainer.scrollTop = messageContainer.scrollHeight;
    }

    // ==========================================
    // 2. CONFIRMATION FOR BUDGETS
    // ==========================================
    function renderBudgetConfirmationCard(data, replyText, container, isMultiple) {
        if (replyText) {
            renderBotTextReply(replyText, container);
        }

        const items = data.items || [];
        const cardId = 'card-budget-' + Date.now();
        window.aiPendingBudgets[cardId] = data;

        const cardEl = document.createElement('div');
        cardEl.id = cardId;
        cardEl.className = 'bg-white border border-gray-200 rounded-2xl p-4 shadow-sm space-y-3';

        let itemsHtml = '';
        items.forEach((item, idx) => {
            itemsHtml += `
                <div class="p-2.5 bg-blue-50/60 border border-blue-100 rounded-xl space-y-1 text-xs">
                    <div class="flex items-center justify-between">
                        <span class="font-bold text-gray-900">🎯 ${escapeHtml(item.name || item.category_name)}</span>
                        <span class="font-extrabold text-[#234066]">${escapeHtml(item.amount_formatted)}</span>
                    </div>
                    <div class="flex items-center justify-between text-[11px] text-gray-500">
                        <span class="inline-flex items-center gap-1 font-semibold text-blue-700 bg-blue-100/70 px-1.5 py-0.5 rounded text-[10px]">
                            📁 ${escapeHtml(item.category_name)}
                        </span>
                        <span>Periode: ${escapeHtml(item.month_name)} ${escapeHtml(item.year)}</span>
                    </div>
                </div>
            `;
        });

        const headerTitle = isMultiple || items.length > 1 
            ? `🎯 Rencana ${items.length} Anggaran Kebutuhan`
            : `🎯 Rencana Anggaran Kebutuhan`;

        cardEl.innerHTML = `
            <div class="space-y-2.5">
                <div class="flex items-center justify-between pb-1.5 border-b border-gray-100">
                    <span class="text-sm font-bold text-gray-800">${headerTitle}</span>
                    <span class="text-xs font-extrabold text-[#234066]">${escapeHtml(data.total_amount_formatted)}</span>
                </div>

                <div class="space-y-1.5 max-h-48 overflow-y-auto pr-1">
                    ${itemsHtml}
                </div>

                <p class="text-[11px] text-gray-400 italic">
                    Setiap anggaran pos ini otomatis terhubung ke kategori standar dan mengontrol pengeluaran riil Anda.
                </p>

                <hr class="border-gray-200 my-2">

                <div id="actions-${cardId}" class="flex items-center gap-2 pt-1">
                    <button type="button" 
                            onclick="cancelBudget('${cardId}')"
                            class="px-3.5 py-2 bg-gray-100 hover:bg-gray-200 text-gray-600 hover:text-gray-800 text-xs font-semibold rounded-xl transition-all">
                        Batal
                    </button>
                    <button type="button" 
                            onclick="confirmAndSaveBudgets('${cardId}')"
                            class="flex-1 px-4 py-2.5 bg-[#234066] hover:bg-[#1a304e] text-white text-xs font-bold rounded-xl shadow-sm transition-all text-center flex items-center justify-center gap-1.5 hover:scale-[1.01] active:scale-[0.99]">
                        <span>🎯 Simpan Anggaran (${items.length} Kebutuhan)</span>
                    </button>
                </div>
            </div>
        `;

        container.appendChild(cardEl);
        container.scrollTop = container.scrollHeight;
    }

    function cancelBudget(cardId) {
        delete window.aiPendingBudgets[cardId];
        const actionsContainer = document.getElementById('actions-' + cardId);
        if (actionsContainer) {
            actionsContainer.innerHTML = `
                <div class="w-full text-center py-1.5 bg-gray-100 border border-gray-200 rounded-xl text-xs font-semibold text-gray-500">
                    ✕ Penetapan anggaran dibatalkan
                </div>
            `;
        }
        const messageContainer = document.getElementById('ai-chat-messages');
        renderBotTextReply('Baik, penetapan anggaran dibatalkan. Ada yang ingin diatur kembali?', messageContainer);
        messageContainer.scrollTop = messageContainer.scrollHeight;
    }

    async function confirmAndSaveBudgets(cardId) {
        const data = window.aiPendingBudgets[cardId];
        const actionsContainer = document.getElementById('actions-' + cardId);

        if (!data || !data.items || data.items.length === 0) {
            alert('Data anggaran tidak ditemukan.');
            return;
        }

        if (actionsContainer) {
            actionsContainer.innerHTML = `
                <div class="w-full text-center py-2 bg-blue-50 border border-blue-200 rounded-xl text-xs font-semibold text-[#234066] flex items-center justify-center gap-2">
                    <span class="inline-block w-3.5 h-3.5 rounded-full border-2 border-[#234066] border-t-transparent animate-spin"></span>
                    <span>Menyimpan anggaran...</span>
                </div>
            `;
        }

        const payload = data.items.length === 1
            ? {
                name: data.items[0].name || data.items[0].category_name,
                category_id: data.items[0].category_id,
                amount: data.items[0].amount,
                month: data.items[0].month,
                year: data.items[0].year,
            }
            : {
                items: data.items.map(it => ({
                    name: it.name || it.category_name,
                    category_id: it.category_id,
                    amount: it.amount,
                    month: it.month,
                    year: it.year,
                }))
            };

        try {
            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
            const response = await fetch('/ai-chat/save-budget', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken || ''
                },
                body: JSON.stringify(payload)
            });

            const resData = await response.json();
            const messageContainer = document.getElementById('ai-chat-messages');

            if (response.ok) {
                delete window.aiPendingBudgets[cardId];
                if (actionsContainer) {
                    actionsContainer.innerHTML = `
                        <div class="w-full text-center py-2 bg-emerald-50 border border-emerald-200 rounded-xl text-xs font-bold text-emerald-700 flex items-center justify-center gap-1.5">
                            <span>✓ Berhasil! Anggaran telah disimpan</span>
                        </div>
                    `;
                }
                renderBotSuccessReply(`<strong>Berhasil!</strong> ${escapeHtml(resData.message || 'Anggaran berhasil ditetapkan.')} Anda dapat memantau realisasinya di menu <a href="/anggaran" class="underline font-bold text-blue-700">Anggaran</a>.`, messageContainer);
            } else {
                if (actionsContainer) {
                    actionsContainer.innerHTML = `
                        <div class="w-full text-center py-2 bg-rose-50 border border-rose-200 rounded-xl text-xs font-bold text-rose-700">
                            ✕ Gagal: ${escapeHtml(resData.message || 'Terjadi kesalahan')}
                        </div>
                    `;
                }
            }
        } catch (e) {
            alert('Terjadi kesalahan jaringan.');
        }

        const messageContainer = document.getElementById('ai-chat-messages');
        messageContainer.scrollTop = messageContainer.scrollHeight;
    }

    // Cancel Single Transaction
    function cancelTransaction(cardId) {
        delete window.aiPendingTransactions[cardId];
        const actionsContainer = document.getElementById('actions-' + cardId);
        if (actionsContainer) {
            actionsContainer.innerHTML = `
                <div class="w-full text-center py-1.5 bg-gray-100 border border-gray-200 rounded-xl text-xs font-semibold text-gray-500">
                    ✕ Transaksi dibatalkan (Tidak disimpan)
                </div>
            `;
        }
        const messageContainer = document.getElementById('ai-chat-messages');
        renderBotTextReply('Baik, transaksi dibatalkan dan <strong>tidak disimpan</strong> ke database. Ada transaksi lain yang ingin dicatat?', messageContainer);
        messageContainer.scrollTop = messageContainer.scrollHeight;
    }

    // Confirm Single Transaction
    async function confirmAndSaveTransaction(cardId) {
        const data = window.aiPendingTransactions[cardId];
        const actionsContainer = document.getElementById('actions-' + cardId);

        if (!data) {
            alert('Data transaksi tidak ditemukan atau sudah diproses.');
            return;
        }

        const descInput = document.getElementById('input-desc-' + cardId);
        const savingSelect = document.getElementById('select-saving-' + cardId);
        const categorySelect = document.getElementById('select-category-' + cardId);
        const budgetSelect = document.getElementById('select-budget-' + cardId);

        const description = (descInput && descInput.value.trim()) ? descInput.value.trim() : (data.description || 'Transaksi AI');
        const savingsId = savingSelect ? savingSelect.value : data.savings_id;
        const categoryId = categorySelect ? categorySelect.value : data.category_id;
        const budgetItemId = budgetSelect ? budgetSelect.value : (data.budget_item_id || '');

        if (!savingsId) {
            alert('Silakan pilih rekening tabungan terlebih dahulu.');
            return;
        }

        const payload = {
            savings_id: parseInt(savingsId),
            category_id: categoryId ? parseInt(categoryId) : null,
            budget_item_id: budgetItemId ? parseInt(budgetItemId) : null,
            type: data.type,
            amount: parseFloat(data.amount),
            description: description,
            transaction_date: data.date
        };

        if (actionsContainer) {
            actionsContainer.innerHTML = `
                <div class="w-full text-center py-2 bg-blue-50 border border-blue-200 rounded-xl text-xs font-semibold text-[#234066] flex items-center justify-center gap-2">
                    <span class="inline-block w-3.5 h-3.5 rounded-full border-2 border-[#234066] border-t-transparent animate-spin"></span>
                    <span>Menyimpan ke database...</span>
                </div>
            `;
        }

        const messageContainer = document.getElementById('ai-chat-messages');

        try {
            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
            const response = await fetch('/ai-chat/save', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken || ''
                },
                body: JSON.stringify(payload)
            });

            if (response.ok) {
                const resData = await response.json();
                delete window.aiPendingTransactions[cardId];

                if (descInput) descInput.disabled = true;
                if (savingSelect) savingSelect.disabled = true;
                if (categorySelect) categorySelect.disabled = true;

                if (actionsContainer) {
                    actionsContainer.innerHTML = `
                        <div class="w-full text-center py-2 bg-emerald-50 border border-emerald-200 rounded-xl text-xs font-bold text-emerald-700 flex items-center justify-center gap-1.5">
                            <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 text-emerald-600" viewBox="0 0 20 20" fill="currentColor">
                                <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd" />
                            </svg>
                            <span>✓ Berhasil Disimpan ke Database</span>
                        </div>
                    `;
                }

                renderBotSuccessReply(`
                    <strong>Transaksi Berhasil Disimpan!</strong><br>
                    ${escapeHtml(resData.message)}<br>
                    <span class="text-xs text-emerald-800 font-medium">Saldo terkini: <strong>${escapeHtml(resData.formatted_balance || '')}</strong></span>
                `, messageContainer);

                // Auto update saldo di UI jika elemen ada
                const balanceDisplay = document.querySelector('.balance-amount');
                if (balanceDisplay && resData.formatted_balance && !balanceDisplay.textContent.includes('••••••••')) {
                    balanceDisplay.textContent = resData.formatted_balance;
                }
            } else {
                const errData = await response.json().catch(() => ({}));
                if (actionsContainer) {
                    actionsContainer.innerHTML = `
                        <div class="w-full text-center py-2 bg-rose-50 border border-rose-200 rounded-xl text-xs font-bold text-rose-700">
                            ✕ Gagal: ${escapeHtml(errData.message || 'Terjadi kesalahan sistem')}
                        </div>
                    `;
                }
            }
        } catch (err) {
            if (actionsContainer) {
                actionsContainer.innerHTML = `
                    <div class="w-full text-center py-2 bg-rose-50 border border-rose-200 rounded-xl text-xs font-bold text-rose-700">
                        ✕ Gagal menyimpan. Silakan coba kembali.
                    </div>
                `;
            }
        }

        messageContainer.scrollTop = messageContainer.scrollHeight;
    }

    function formatInlineMarkdown(escapedLine) {
        return escapedLine
            .replace(/&lt;strong&gt;/gi, '<strong class="font-bold text-slate-900 dark:text-white">')
            .replace(/&lt;\/strong&gt;/gi, '</strong>')
            .replace(/&lt;b&gt;/gi, '<strong class="font-bold text-slate-900 dark:text-white">')
            .replace(/&lt;\/b&gt;/gi, '</strong>')
            .replace(/&lt;em&gt;/gi, '<em>')
            .replace(/&lt;\/em&gt;/gi, '</em>')
            .replace(/&lt;br\s*\/?&gt;/gi, '<br>')
            .replace(/`([^`]+)`/g, '<code class="px-1.5 py-0.5 rounded bg-slate-100 dark:bg-slate-700/80 text-indigo-700 dark:text-indigo-300 font-mono text-[12px]">$1</code>')
            .replace(/\*\*(.+?)\*\*/g, '<strong class="font-bold text-slate-900 dark:text-white">$1</strong>')
            .replace(/(^|[^*])\*([^*]+?)\*(?!\*)/g, '$1<em class="italic">$2</em>');
    }

    function renderLatexFallback(expr, displayMode) {
        let s = String(expr || '').trim();
        // Konversi simbol umum & \text / \mathbf / \frac sebagai fallback jika KaTeX belum termuat
        s = s
            .replace(/\\approx/g, '≈')
            .replace(/\\times/g, '×')
            .replace(/\\div/g, '÷')
            .replace(/\\cdot/g, '·')
            .replace(/\\pm/g, '±')
            .replace(/\\leq?/g, '≤')
            .replace(/\\geq?/g, '≥')
            .replace(/\\neq/g, '≠')
            .replace(/\\rightarrow|\\to/g, '→')
            .replace(/\\leftarrow/g, '←')
            .replace(/\\%/g, '%');

        let escaped = escapeHtml(s);
        escaped = escaped
            .replace(/\\text\{([^{}]+)\}/g, '<span class="font-sans">$1</span>')
            .replace(/\\textbf\{([^{}]+)\}|\\mathbf\{([^{}]+)\}/g, '<strong class="font-bold">$1$2</strong>')
            .replace(/\\frac\{([^{}]+)\}\{([^{}]+)\}/g, '<span class="inline-flex flex-col items-center align-middle mx-1 text-[12px] leading-tight"><span class="border-b border-current px-1.5 pb-0.5">$1</span><span class="px-1.5 pt-0.5">$2</span></span>');

        return displayMode
            ? `<span class="inline-block font-serif text-sm text-slate-900 dark:text-white">${escaped}</span>`
            : `<span class="font-serif text-slate-900 dark:text-white">${escaped}</span>`;
    }

    function renderMathHtml(expr, displayMode) {
        const cleanExpr = String(expr || '').trim();
        let rendered = '';
        if (window.katex && typeof window.katex.renderToString === 'function') {
            try {
                rendered = window.katex.renderToString(cleanExpr, {
                    displayMode: !!displayMode,
                    throwOnError: false,
                    strict: false
                });
            } catch (_) {
                rendered = renderLatexFallback(cleanExpr, displayMode);
            }
        } else {
            rendered = renderLatexFallback(cleanExpr, displayMode);
        }

        if (displayMode) {
            return `<div class="my-2.5 px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-900/60 border border-slate-200/80 dark:border-slate-700/70 overflow-x-auto text-center">${rendered}</div>`;
        }
        return `<span class="inline-block align-middle mx-0.5">${rendered}</span>`;
    }

    function formatChatText(text) {
        if (!text) return '';
        // Normalisasi bullet/nomor yang terpecah ke baris baru (misal "•\nTeks")
        let normalized = String(text)
            .replace(/\r\n/g, '\n')
            .replace(/([•\-\*]|\d+\.)[ \t]*\n+[ \t]*(?=[^\n•\-\*\d])/g, '$1 ');

        // Ekstrak blok rumus LaTeX sebelum escapeHtml agar sintaks math tidak rusak
        const mathBlocks = [];
        const pushMath = (expr, displayMode) => {
            const idx = mathBlocks.length;
            mathBlocks.push(renderMathHtml(expr, displayMode));
            return displayMode ? `\n@@MATH_BLOCK_${idx}@@\n` : `@@MATH_INLINE_${idx}@@`;
        };

        normalized = normalized
            .replace(/\$\$([\s\S]+?)\$\$/g, (_, expr) => pushMath(expr, true))
            .replace(/\\\[([\s\S]+?)\\\]/g, (_, expr) => pushMath(expr, true))
            .replace(/\\\(([\s\S]+?)\\\)/g, (_, expr) => pushMath(expr, false))
            .replace(/(?<!\\)\$(?!\s)([^$\n]+?)(?<!\s)\$/g, (full, expr) => {
                // Hindari salah deteksi nominal mata uang seperti "$100 ... $200"
                const looksLikeMath = /[\\^_{}=]|\\frac|\\text|\\approx|\\times/.test(expr);
                const startsWithPlainNumber = /^\d[\d.,]*(\s|$)/.test(expr.trim());
                if (!looksLikeMath && startsWithPlainNumber) return full;
                return pushMath(expr, false);
            });

        const restoreMath = (str) => str
            .replace(/@@MATH_BLOCK_(\d+)@@/g, (_, idx) => mathBlocks[Number(idx)] || '')
            .replace(/@@MATH_INLINE_(\d+)@@/g, (_, idx) => mathBlocks[Number(idx)] || '');

        const lines = escapeHtml(normalized).split('\n');
        const html = [];
        let listType = null; // 'ul' | 'ol'
        let tableRows = [];

        const closeList = () => {
            if (listType === 'ul') html.push('</ul>');
            if (listType === 'ol') html.push('</ol>');
            listType = null;
        };

        const flushTable = () => {
            if (!tableRows.length) return;
            const parsed = tableRows.map(r => r.replace(/^\||\|$/g, '').split('|').map(c => c.trim()));
            const hasSep = parsed.length >= 2 && parsed[1].every(c => /^:?-{2,}:?$/.test(c));
            const header = hasSep ? parsed[0] : null;
            const body = hasSep ? parsed.slice(2) : parsed;
            let t = '<div class="overflow-x-auto my-2 rounded-xl border border-slate-200 dark:border-slate-700"><table class="w-full text-xs text-left border-collapse">';
            if (header) {
                t += '<thead class="bg-slate-100 dark:bg-slate-700/60 font-bold text-slate-700 dark:text-slate-200"><tr>' +
                    header.map(h => `<th class="px-2.5 py-1.5 border-b border-slate-200 dark:border-slate-700">${formatInlineMarkdown(h)}</th>`).join('') +
                    '</tr></thead>';
            }
            t += '<tbody class="divide-y divide-slate-100 dark:divide-slate-700/60">' +
                body.map(row => '<tr>' + row.map(c => `<td class="px-2.5 py-1.5">${formatInlineMarkdown(c)}</td>`).join('') + '</tr>').join('') +
                '</tbody></table></div>';
            html.push(t);
            tableRows = [];
        };

        for (let i = 0; i < lines.length; i++) {
            const raw = lines[i];
            const trimmed = raw.trim();

            // Tabel Markdown
            if (trimmed.startsWith('|') && trimmed.endsWith('|') && trimmed.length > 2) {
                closeList();
                tableRows.push(trimmed);
                continue;
            }
            flushTable();

            if (trimmed === '') {
                closeList();
                continue;
            }

            // Display Math Block ($$ ... $$ atau \[ ... \])
            const mathBlockMatch = trimmed.match(/^@@MATH_BLOCK_(\d+)@@$/);
            if (mathBlockMatch) {
                closeList();
                html.push(mathBlocks[Number(mathBlockMatch[1])] || '');
                continue;
            }

            // Horizontal rule
            if (/^(-{3,}|\*{3,})$/.test(trimmed)) {
                closeList();
                html.push('<hr class="my-2.5 border-slate-200 dark:border-slate-700">');
                continue;
            }

            // Headings (#, ##, ###)
            const hMatch = trimmed.match(/^(#{1,3})\s+(.+)$/);
            if (hMatch) {
                closeList();
                const level = hMatch[1].length;
                const cls = level === 1
                    ? 'text-base font-extrabold text-slate-900 dark:text-white mt-3 mb-1'
                    : (level === 2
                        ? 'text-[14px] font-extrabold text-slate-900 dark:text-white mt-3 mb-1 pt-1 border-t border-slate-100 dark:border-slate-700/60 first:border-t-0 first:mt-0'
                        : 'text-[13px] font-bold text-indigo-700 dark:text-indigo-300 mt-2 mb-0.5');
                html.push(`<div class="${cls}">${formatInlineMarkdown(hMatch[2])}</div>`);
                continue;
            }

            // Blockquote
            const bqMatch = trimmed.match(/^&gt;\s*(.+)$/);
            if (bqMatch) {
                closeList();
                html.push(`<blockquote class="border-l-2 border-indigo-400 pl-3 py-1 my-1.5 text-xs text-slate-600 dark:text-slate-300 bg-indigo-50/40 dark:bg-indigo-950/30 rounded-r-lg">${formatInlineMarkdown(bqMatch[1])}</blockquote>`);
                continue;
            }

            // Bullet list (-, *, •)
            const ulMatch = trimmed.match(/^(?:[-*]|•)\s+(.+)$/);
            if (ulMatch) {
                if (listType !== 'ul') {
                    closeList();
                    listType = 'ul';
                    html.push('<ul class="space-y-1 my-1.5 pl-1">');
                }
                html.push(`<li class="flex items-start gap-2"><span class="text-indigo-500 dark:text-indigo-400 font-bold leading-snug select-none">•</span><span class="flex-1">${formatInlineMarkdown(ulMatch[1])}</span></li>`);
                continue;
            }

            // Numbered list (1., 2., ...)
            const olMatch = trimmed.match(/^(\d+)\.\s+(.+)$/);
            if (olMatch) {
                if (listType !== 'ol') {
                    closeList();
                    listType = 'ol';
                    html.push('<ol class="space-y-1.5 my-1.5 pl-0.5">');
                }
                html.push(`<li class="flex items-start gap-2"><span class="inline-flex items-center justify-center min-w-[1.25rem] h-5 px-1 rounded-md bg-indigo-50 dark:bg-indigo-950/60 text-indigo-700 dark:text-indigo-300 text-[11px] font-bold shrink-0 mt-0.5">${olMatch[1]}</span><span class="flex-1">${formatInlineMarkdown(olMatch[2])}</span></li>`);
                continue;
            }

            // Paragraf biasa
            closeList();
            html.push(`<p class="my-1 leading-relaxed">${formatInlineMarkdown(trimmed)}</p>`);
        }

        flushTable();
        closeList();
        return restoreMath(html.join(''));
    }

    function renderBotTextReply(text, container) {
        const replyEl = document.createElement('div');
        replyEl.className = 'flex justify-start gap-2.5 items-start animate-fade-in';
        const formattedContent = formatChatText(text);

        replyEl.innerHTML = `
            <div class="w-7 h-7 rounded-lg bg-indigo-600 text-white flex items-center justify-center flex-shrink-0 shadow-xs mt-0.5">
                <svg class="w-4 h-4 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9.813 15.904L9 18.75l-.813-2.846a4.5 4.5 0 00-3.09-3.09L2.25 12l2.846-.813a4.5 4.5 0 003.09-3.09L9 5.25l.813 2.846a4.5 4.5 0 003.09 3.09L15.75 12l-2.846.813a4.5 4.5 0 00-3.09 3.09z" />
                </svg>
            </div>
            <div class="ai-bot-bubble bg-white dark:bg-slate-800/95 text-gray-800 dark:text-slate-100 text-sm px-4 py-3 rounded-2xl rounded-tl-xs max-w-[85%] border border-gray-200/70 dark:border-slate-700 shadow-xs leading-relaxed break-words space-y-1.5">
                ${formattedContent}
            </div>
        `;
        container.appendChild(replyEl);
    }

    function renderBotSuccessReply(html, container) {
        const replyEl = document.createElement('div');
        replyEl.className = 'flex justify-start gap-2.5 items-start animate-fade-in';
        replyEl.innerHTML = `
            <div class="w-7 h-7 rounded-xl bg-emerald-600 text-white flex items-center justify-center flex-shrink-0 text-xs shadow-xs mt-0.5">
                <svg class="w-4 h-4 text-white" viewBox="0 0 20 20" fill="currentColor">
                    <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd" />
                </svg>
            </div>
            <div class="bg-emerald-50/90 text-emerald-950 text-sm px-4 py-3 rounded-2xl rounded-tl-xs max-w-[85%] border border-emerald-200/80 shadow-xs leading-relaxed break-words space-y-1">
                ${html}
            </div>
        `;
        container.appendChild(replyEl);
    }

    function escapeHtml(text) {
        if (!text) return '';
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }

    async function handleAiImageSelect(fileInput) {
        const file = fileInput.files && fileInput.files[0];
        if (!file) return;

        const messageContainer = document.getElementById('ai-chat-messages');
        const textInput = document.getElementById('ai-chatbot-input');
        const caption = textInput ? textInput.value.trim() : '';
        if (!messageContainer) return;

        document.getElementById('ai-quick-suggestions')?.classList.add('hidden');

        // Preview image bubble from user
        const previewUrl = URL.createObjectURL(file);
        const userBubble = document.createElement('div');
        userBubble.className = 'flex justify-end animate-fade-in';
        userBubble.innerHTML = `
            <div class="bg-[#234066] text-white p-2 rounded-2xl rounded-tr-xs max-w-[78%] shadow-xs space-y-1.5">
                <img src="${previewUrl}" alt="Uploaded receipt" class="rounded-xl max-h-48 w-auto object-contain bg-black/10">
                ${caption ? `<p class="text-xs px-1.5 pb-1">${escapeHtml(caption)}</p>` : '<p class="text-[10px] text-blue-100 px-1.5">📷 Mengirim gambar untuk deteksi OCR...</p>'}
            </div>
        `;
        messageContainer.appendChild(userBubble);

        if (textInput) {
            textInput.value = '';
            textInput.style.height = 'auto';
        }
        fileInput.value = '';
        messageContainer.scrollTop = messageContainer.scrollHeight;

        const loadingId = 'ai-ocr-loading-' + Date.now();
        const loadingEl = document.createElement('div');
        loadingEl.id = loadingId;
        loadingEl.className = 'flex justify-start gap-2.5 items-start animate-fade-in';
        loadingEl.innerHTML = `
            <div class="w-7 h-7 rounded-xl bg-gradient-to-tr from-[#1b3252] to-[#2e5283] text-white flex items-center justify-center flex-shrink-0 text-xs shadow-xs mt-0.5">
                <svg class="w-4 h-4 animate-spin" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
                    <circle cx="12" cy="12" r="9" class="opacity-25"></circle>
                    <path d="M12 3a9 9 0 0 1 9 9" class="opacity-90"></path>
                </svg>
            </div>
            <div class="bg-white text-gray-800 text-xs px-4 py-3 rounded-2xl rounded-tl-xs w-[82%] max-w-xs border border-gray-200/80 shadow-xs space-y-2">
                <div class="flex items-center justify-between gap-2">
                    <span class="ai-ocr-stage font-semibold text-[#1b3252]">Mengunggah gambar...</span>
                    <span class="ai-ocr-pct font-extrabold text-indigo-600 tabular-nums">5%</span>
                </div>
                <div class="w-full h-2 bg-gray-100 rounded-full overflow-hidden">
                    <div class="ai-ocr-bar h-full bg-gradient-to-r from-blue-600 to-indigo-600 rounded-full transition-all duration-300" style="width: 5%"></div>
                </div>
                <p class="ai-ocr-sub text-[11px] text-gray-500">Menyiapkan file untuk pembacaan OCR lokal...</p>
            </div>
        `;
        messageContainer.appendChild(loadingEl);
        messageContainer.scrollTop = messageContainer.scrollHeight;

        const setOcrProgress = (pct, stageText, subText) => {
            const pctEl = loadingEl.querySelector('.ai-ocr-pct');
            const barEl = loadingEl.querySelector('.ai-ocr-bar');
            const stageEl = loadingEl.querySelector('.ai-ocr-stage');
            const subEl = loadingEl.querySelector('.ai-ocr-sub');
            if (pctEl) pctEl.textContent = `${pct}%`;
            if (barEl) barEl.style.width = `${pct}%`;
            if (stageEl && stageText) stageEl.textContent = stageText;
            if (subEl && subText) subEl.textContent = subText;
        };

        let progressTimer = null;
        try {
            const formData = new FormData();
            formData.append('image', file);
            if (caption) formData.append('caption', caption);

            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');

            const { ok, status, data: resData } = await new Promise((resolve, reject) => {
                const xhr = new XMLHttpRequest();
                xhr.open('POST', '/ai-chat/parse-image', true);
                xhr.setRequestHeader('Accept', 'application/json');
                if (csrfToken) xhr.setRequestHeader('X-CSRF-TOKEN', csrfToken);

                let currentPct = 5;
                xhr.upload.onprogress = (ev) => {
                    if (ev.lengthComputable) {
                        const uploadPct = Math.max(5, Math.min(30, Math.round((ev.loaded / ev.total) * 30)));
                        currentPct = uploadPct;
                        setOcrProgress(uploadPct, 'Mengunggah gambar...', `Mengirim gambar ke server (${uploadPct}%)...`);
                    }
                };

                xhr.upload.onload = () => {
                    currentPct = 35;
                    setOcrProgress(35, 'Membaca teks (Tesseract OCR)...', 'Mengekstrak teks struk / mutasi secara lokal...');
                    progressTimer = setInterval(() => {
                        if (currentPct < 92) {
                            currentPct += (currentPct < 60 ? 7 : 3);
                            currentPct = Math.min(92, currentPct);
                            if (currentPct < 60) {
                                setOcrProgress(currentPct, 'Membaca teks (Tesseract OCR)...', 'Mengekstrak teks struk / mutasi secara lokal...');
                            } else if (currentPct < 82) {
                                setOcrProgress(currentPct, 'Menganalisa data dengan AI...', 'Mengidentifikasi nominal, tanggal, merchant, & kategori...');
                            } else {
                                setOcrProgress(currentPct, 'Menyusun detail transaksi...', 'Mencocokkan rekening tujuan & pos anggaran...');
                            }
                        }
                    }, 450);
                };

                xhr.onload = () => {
                    if (progressTimer) clearInterval(progressTimer);
                    setOcrProgress(100, 'Selesai!', 'Menyiapkan hasil deteksi...');
                    let parsed = {};
                    try { parsed = JSON.parse(xhr.responseText || '{}'); } catch (_) {}
                    resolve({ ok: xhr.status >= 200 && xhr.status < 300, status: xhr.status, data: parsed });
                };

                xhr.onerror = () => {
                    if (progressTimer) clearInterval(progressTimer);
                    reject(new Error('Network error'));
                };

                xhr.send(formData);
            });

            document.getElementById(loadingId)?.remove();

            if (ok) {
                if (resData.intent === 'RECORD_TRANSACTION' && resData.data) {
                    const badgeHtml = `<div class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-bold bg-indigo-50 text-indigo-700 border border-indigo-200 mb-1">🏷️ Kategori Terdeteksi: ${escapeHtml(resData.image_category_label || 'Dokumen Keuangan')}</div>`;
                    const badgeWrap = document.createElement('div');
                    badgeWrap.innerHTML = badgeHtml;
                    messageContainer.appendChild(badgeWrap);

                    renderConfirmationCard(resData.data, resData.reply, messageContainer, resData.is_multiple);
                } else {
                    renderBotTextReply(resData.reply || 'AI tidak dapat memproses gambar ini karena bukan termasuk kategori dokumen keuangan.', messageContainer);
                }
            } else {
                renderBotTextReply(resData.reply || resData.message || 'Gagal memproses gambar. Pastikan format JPG/PNG/WEBP dan ukuran maksimal 5MB.', messageContainer);
            }
        } catch (err) {
            if (progressTimer) clearInterval(progressTimer);
            document.getElementById(loadingId)?.remove();
            renderBotTextReply('Koneksi terputus saat mengunggah gambar.', messageContainer);
        }

        messageContainer.scrollTop = messageContainer.scrollHeight;
    }

    // =========================================================================
    // VOICE CONVERSATION MODE, LIVE TRANSCRIPTOR & PUSH-TO-TEXT ENGINE
    // =========================================================================
    window.aiVoiceMode = false;
    window.aiTtsEnabled = true;
    window.aiRecognition = null;
    window.aiIsListening = false;
    window.aiVoiceAutoSubmit = false;
    window.aiFinalTranscript = '';

    function getSpeechRecognitionClass() {
        return window.SpeechRecognition || window.webkitSpeechRecognition || null;
    }

    function toggleVoiceMode() {
        const panel = document.getElementById('ai-voice-panel');
        const btn = document.getElementById('ai-voice-mode-btn');
        if (!panel) return;

        window.aiVoiceMode = !window.aiVoiceMode;
        if (window.aiVoiceMode) {
            panel.classList.remove('hidden');
            if (btn) btn.classList.add('bg-emerald-500/30', 'text-emerald-200');
            if (!getSpeechRecognitionClass()) {
                const tEl = document.getElementById('ai-voice-transcript');
                if (tEl) tEl.textContent = 'Browser ini belum mendukung Speech-to-Text. Gunakan Chrome/Edge/Safari untuk fitur suara.';
            }
        } else {
            panel.classList.add('hidden');
            if (btn) btn.classList.remove('bg-emerald-500/30', 'text-emerald-200');
            stopPushToTalk(false);
            stopAiSpeech();
        }
    }

    function toggleAiTts() {
        window.aiTtsEnabled = !window.aiTtsEnabled;
        const btn = document.getElementById('ai-tts-toggle-btn');
        if (btn) {
            btn.textContent = window.aiTtsEnabled ? '🔊 Suara AI: ON' : '🔇 Suara AI: OFF';
        }
        if (!window.aiTtsEnabled) {
            stopAiSpeech();
        }
    }

    function togglePushToText() {
        if (window.aiIsListening) {
            stopPushToTalk(false);
        } else {
            startPushToTalk(false);
        }
    }

    function startPushToTalk(autoSubmitOnStop) {
        const SpeechRec = getSpeechRecognitionClass();
        if (!SpeechRec) {
            alert('Browser Anda belum mendukung fitur dikte suara (Web Speech API). Gunakan Google Chrome, Edge, atau Safari.');
            return;
        }
        if (window.aiIsListening) return;

        stopAiSpeech();
        window.aiVoiceAutoSubmit = !!autoSubmitOnStop;
        window.aiFinalTranscript = '';

        const recognition = new SpeechRec();
        recognition.lang = 'id-ID';
        recognition.interimResults = true;
        recognition.continuous = true;

        const input = document.getElementById('ai-chatbot-input');
        const micBtn = document.getElementById('ai-mic-btn');
        const pttBtn = document.getElementById('ai-ptt-hold-btn');
        const pttLabel = document.getElementById('ai-ptt-label');
        const transcriptEl = document.getElementById('ai-voice-transcript');
        const statusDot = document.getElementById('ai-voice-status-dot');
        const statusText = document.getElementById('ai-voice-status-text');

        recognition.onstart = function() {
            window.aiIsListening = true;
            if (micBtn) micBtn.classList.add('bg-rose-100', 'text-rose-600', 'animate-pulse');
            if (pttBtn) pttBtn.classList.add('from-rose-500', 'to-red-600', 'scale-105');
            if (pttLabel) pttLabel.textContent = 'Mendengarkan... Lepas untuk Kirim';
            if (statusDot) statusDot.className = 'w-2.5 h-2.5 rounded-full bg-rose-400 animate-ping';
            if (statusText) statusText.textContent = 'Mendengarkan suara Anda...';
            if (transcriptEl) transcriptEl.textContent = 'Silakan berbicara...';
        };

        recognition.onresult = function(event) {
            let interim = '';
            let finalPart = '';
            for (let i = event.resultIndex; i < event.results.length; i++) {
                const text = event.results[i][0].transcript;
                if (event.results[i].isFinal) {
                    finalPart += text + ' ';
                } else {
                    interim += text;
                }
            }
            if (finalPart) {
                window.aiFinalTranscript += finalPart;
            }
            const combined = (window.aiFinalTranscript + interim).trim();
            if (transcriptEl && combined) {
                transcriptEl.textContent = combined;
            }
            if (input && combined) {
                input.value = combined;
                input.style.height = 'auto';
                input.style.height = Math.min(input.scrollHeight, 128) + 'px';
            }
        };

        recognition.onerror = function(event) {
            if (transcriptEl && event.error !== 'aborted') {
                transcriptEl.textContent = 'Gagal menangkap suara (' + event.error + '). Pastikan izin mikrofon aktif.';
            }
            resetMicVisuals();
        };

        recognition.onend = function() {
            const shouldSubmit = window.aiVoiceAutoSubmit;
            resetMicVisuals();
            if (shouldSubmit && input && input.value.trim()) {
                handleAiChatSubmit();
            }
        };

        window.aiRecognition = recognition;
        try {
            recognition.start();
        } catch (e) {
            resetMicVisuals();
        }
    }

    function stopPushToTalk(autoSubmit) {
        if (!window.aiIsListening || !window.aiRecognition) return;
        if (typeof autoSubmit === 'boolean') {
            window.aiVoiceAutoSubmit = autoSubmit;
        }
        try {
            window.aiRecognition.stop();
        } catch (e) {
            resetMicVisuals();
        }
    }

    function resetMicVisuals() {
        window.aiIsListening = false;
        const micBtn = document.getElementById('ai-mic-btn');
        const pttBtn = document.getElementById('ai-ptt-hold-btn');
        const pttLabel = document.getElementById('ai-ptt-label');
        const statusDot = document.getElementById('ai-voice-status-dot');
        const statusText = document.getElementById('ai-voice-status-text');

        if (micBtn) micBtn.classList.remove('bg-rose-100', 'text-rose-600', 'animate-pulse');
        if (pttBtn) pttBtn.classList.remove('from-rose-500', 'to-red-600', 'scale-105');
        if (pttLabel) pttLabel.textContent = 'Tekan & Tahan untuk Bicara';
        if (statusDot) statusDot.className = 'w-2 h-2 rounded-full bg-emerald-400';
        if (statusText) statusText.textContent = 'Mode Ngobrol Aktif • Siap Mendengarkan';
    }

    function speakAiText(rawText) {
        if (!('speechSynthesis' in window) || !rawText) return;
        stopAiSpeech();

        // Bersihkan simbol markdown/emoji ringan agar suara terdengar natural
        const cleanText = rawText
            .replace(/\*\*(.*?)\*\*/g, '$1')
            .replace(/<[^>]*>/g, ' ')
            .replace(/[#•🩺💡🎯🔥💰📊⚠️✅💳🏷️]/g, '')
            .replace(/\s+/g, ' ')
            .trim();

        if (!cleanText) return;

        const utterance = new SpeechSynthesisUtterance(cleanText);
        utterance.lang = 'id-ID';
        utterance.rate = 1.03;

        const voices = window.speechSynthesis.getVoices();
        const idVoice = voices.find(v => v.lang && v.lang.toLowerCase().startsWith('id'));
        if (idVoice) utterance.voice = idVoice;

        const statusText = document.getElementById('ai-voice-status-text');
        utterance.onstart = () => {
            if (statusText) statusText.textContent = 'Finansia Advisor sedang berbicara...';
        };
        utterance.onend = () => {
            if (statusText && window.aiVoiceMode) statusText.textContent = 'Mode Ngobrol Aktif • Siap Mendengarkan';
        };

        window.speechSynthesis.speak(utterance);
    }

    function stopAiSpeech() {
        if ('speechSynthesis' in window) {
            window.speechSynthesis.cancel();
        }
    }

    // =========================================================================
    // AI FUTURE PLAN GENERATOR CARD
    // =========================================================================
    window.aiPendingFuturePlans = window.aiPendingFuturePlans || {};

    function renderFuturePlanConfirmationCard(data, replyText, container) {
        if (replyText) {
            renderBotTextReply(replyText, container);
        }

        const cardId = 'card-fp-' + Date.now();
        window.aiPendingFuturePlans[cardId] = data;

        const itemsHtml = (data.items || []).map((it, idx) => `
            <div class="p-2.5 bg-gray-50 border border-gray-100 rounded-xl space-y-1 text-xs">
                <div class="flex items-center justify-between gap-2">
                    <span class="font-bold text-gray-800">#${idx + 1} ${escapeHtml(it.title)}</span>
                    <span class="font-extrabold text-indigo-700 shrink-0">${escapeHtml(it.subtotal_formatted)}</span>
                </div>
                <div class="flex items-center justify-between text-[10px] text-gray-500">
                    <span>📅 ${escapeHtml(it.start_date || '-')} s/d ${escapeHtml(it.end_date || '-')}</span>
                    <span>Qty: ${it.quantity}</span>
                </div>
            </div>
        `).join('');

        const cardEl = document.createElement('div');
        cardEl.id = cardId;
        cardEl.className = 'bg-white border border-indigo-200 rounded-2xl p-4 shadow-sm space-y-3';
        cardEl.innerHTML = `
            <div class="space-y-2">
                <div class="flex items-start justify-between gap-2 pb-2 border-b border-gray-100">
                    <div>
                        <span class="text-[10px] font-bold uppercase tracking-wider text-indigo-600">🗓️ Draft Future Plan AI</span>
                        <h4 class="text-sm font-bold text-gray-900">${escapeHtml(data.title)}</h4>
                        <p class="text-[11px] text-gray-500">Target: ${escapeHtml(data.target_date || '-')}</p>
                    </div>
                    <span class="text-xs font-extrabold text-indigo-700 shrink-0">${escapeHtml(data.total_estimated_formatted)}</span>
                </div>

                <div class="space-y-1.5 max-h-52 overflow-y-auto pr-1">
                    ${itemsHtml}
                </div>

                <div id="actions-${cardId}" class="flex items-center gap-2 pt-1">
                    <button type="button" onclick="document.getElementById('${cardId}')?.remove()"
                            class="px-3.5 py-2 bg-gray-100 hover:bg-gray-200 text-gray-600 text-xs font-semibold rounded-xl transition">
                        Batal
                    </button>
                    <button type="button" onclick="confirmAndSaveFuturePlan('${cardId}')"
                            class="flex-1 px-4 py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold rounded-xl shadow-sm transition">
                        ✓ Simpan Future Plan (${(data.items || []).length} Item)
                    </button>
                </div>
            </div>
        `;
        container.appendChild(cardEl);
        container.scrollTop = container.scrollHeight;
    }

    async function confirmAndSaveFuturePlan(cardId) {
        const data = window.aiPendingFuturePlans[cardId];
        const actionsContainer = document.getElementById('actions-' + cardId);
        if (!data) return;

        if (actionsContainer) {
            actionsContainer.innerHTML = '<div class="w-full text-center py-2 text-xs font-semibold text-indigo-700">Menyimpan Future Plan & jadwal Gantt Chart...</div>';
        }

        try {
            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
            const response = await fetch('/ai-chat/save-future-plan', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken || ''
                },
                body: JSON.stringify({
                    title: data.title,
                    description: data.description,
                    target_date: data.target_date,
                    items: data.items
                })
            });

            const resData = await response.json();
            if (response.ok && resData.status === 'success') {
                delete window.aiPendingFuturePlans[cardId];
                if (actionsContainer) {
                    actionsContainer.innerHTML = `
                        <a href="${escapeHtml(resData.redirect_url)}" class="w-full text-center py-2.5 px-4 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl text-xs font-bold transition block">
                            ✓ Tersimpan! Buka Future Plan & Gantt Chart →
                        </a>
                    `;
                }
            } else {
                if (actionsContainer) {
                    actionsContainer.innerHTML = `<div class="text-xs text-rose-600 font-semibold">${escapeHtml(resData.message || 'Gagal menyimpan Future Plan.')}</div>`;
                }
            }
        } catch (err) {
            if (actionsContainer) {
                actionsContainer.innerHTML = '<div class="text-xs text-rose-600 font-semibold">Koneksi gagal saat menyimpan.</div>';
            }
        }
    }
</script>

<?php session_start(); ?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sambung Kata - Game Kata Bahasa Indonesia</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Playfair+Display:wght@600;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Inter', sans-serif; background: linear-gradient(135deg, #f8fafc 0%, #ffffff 50%, #f1f5f9 100%); }
        .serif { font-family: 'Playfair Display', serif; }
        .minimal-card { background: #ffffff; border-radius: 24px; box-shadow: 0 4px 24px -1px rgba(0,0,0,0.04); border: 1px solid rgba(0,0,0,0.04); }
        .input-field { background: #fafafa; border: 1px solid #e5e7eb; border-radius: 12px; transition: all 0.2s ease; }
        .input-field:focus { background: #fff; border-color: #94a3b8; box-shadow: 0 0 0 3px rgba(148,163,184,0.1); outline: none; }
        .btn-primary { background: linear-gradient(135deg, #475569 0%, #334155 100%); transition: all 0.3s ease; }
        .btn-primary:hover { transform: translateY(-1px); box-shadow: 0 4px 16px -2px rgba(0,0,0,0.12); }
        .btn-reset { background: linear-gradient(135deg, #dc2626 0%, #b91c1c 100%); transition: all 0.3s ease; }
        .btn-reset:hover { transform: translateY(-1px); box-shadow: 0 4px 16px -2px rgba(220,38,38,0.3); }
        .word-card { transition: all 0.2s ease; cursor: pointer; }
        .word-card:hover { transform: translateY(-2px); box-shadow: 0 8px 16px -4px rgba(0,0,0,0.1); }
        .word-card.used { opacity: 0; pointer-events: none; transform: scale(0.9); }
        .word-card:not(.used):hover { background: #f1f5f9 !important; }
        .stats-badge { background: linear-gradient(135deg, #f1f5f9 0%, #e2e8f0 100%); }
    </style>
</head>
<body>
    <div id="app"></div>

    <script>
        // State management
        const state = {
            usedWords: new Set(),
            searchResults: [],
            isInitialized: false
        };

        // Initialize app on DOM ready
        document.addEventListener('DOMContentLoaded', function() {
            loadApp();
        });

        function loadApp() {
            document.getElementById('app').innerHTML = `
                <div class="min-h-screen">
                    <!-- Navigation -->
                    <nav class="bg-white border-b border-slate-200 sticky top-0 z-50">
                        <div class="max-w-6xl mx-auto px-6 py-4">
                            <div class="flex items-center justify-between flex-wrap gap-4">
                                <div class="flex items-center gap-3">
                                    <span class="text-3xl">📚</span>
                                    <div>
                                        <h1 class="text-lg font-semibold text-slate-800">Sambung Kata</h1>
                                        <p class="text-xs text-slate-500">Game Kata Bahasa Indonesia</p>
                                    </div>
                                </div>
                                <div class="flex items-center gap-3">
                                    <div class="stats-badge px-4 py-2 rounded-xl">
                                        <span class="text-xs text-slate-500">Terpakai: </span>
                                        <span id="usedCount" class="font-semibold text-slate-700">0</span>
                                    </div>
                                    <button onclick="resetAll()" class="btn-reset px-5 py-2.5 rounded-xl text-white font-medium text-sm flex items-center gap-2">
                                        <span>🔄</span> Reset Semua
                                    </button>
                                </div>
                            </div>
                        </div>
                    </nav>

                    <!-- Main Content -->
                    <main class="max-w-6xl mx-auto px-6 py-8">
                        <!-- Search Section -->
                        <div class="minimal-card p-8 mb-6">
                            <h2 class="text-xl font-semibold text-slate-800 mb-6">🔍 Cari Kata</h2>
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-6">
                                <div>
                                    <label class="block text-sm font-medium text-slate-700 mb-2">Awalan (Prefix)</label>
                                    <input type="text" id="prefixSearch" class="input-field w-full px-4 py-3" placeholder="Contoh: ber, me, pe...">
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-slate-700 mb-2">Akhiran (Suffix)</label>
                                    <input type="text" id="suffixSearch" class="input-field w-full px-4 py-3" placeholder="Contoh: kan, an, i...">
                                </div>
                            </div>
                            <div class="flex gap-3 flex-wrap">
                                <button onclick="searchWords()" class="btn-primary px-6 py-3 rounded-xl text-white font-medium text-sm">
                                    🔍 Cari
                                </button>
                                <button onclick="clearSearch()" class="px-6 py-3 bg-white border border-slate-200 hover:bg-slate-50 rounded-xl text-slate-600 font-medium text-sm">
                                    🧹 Bersihkan
                                </button>
                            </div>
                        </div>

                        <!-- Results Section -->
                        <div class="minimal-card p-8">
                            <div class="flex items-center justify-between mb-4">
                                <h3 class="text-lg font-semibold text-slate-800">📋 Hasil Pencarian</h3>
                                <div class="flex items-center gap-4">
                                    <label class="flex items-center gap-2 text-sm text-slate-600 cursor-pointer">
                                        <input type="checkbox" id="hideUsedToggle" checked onchange="toggleHideUsed()">
                                        <span>Sembunyikan yang sudah dipakai</span>
                                    </label>
                                    <span id="resultsCount" class="text-sm text-slate-500"></span>
                                </div>
                            </div>
                            <div id="resultsGrid" class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-6 gap-3">
                                <div class="col-span-full text-center py-12 text-slate-500">
                                    <p>Ketik awalan atau akhiran untuk mencari kata</p>
                                </div>
                            </div>
                        </div>
                    </main>

                    <!-- Footer -->
                    <footer class="bg-white border-t border-slate-200 mt-12">
                        <div class="max-w-6xl mx-auto px-6 py-6">
                            <p class="text-center text-sm text-slate-500">
                                &copy; <?php echo date('Y'); ?> Sambung Kata - Game Kata Bahasa Indonesia
                            </p>
                        </div>
                    </footer>
                </div>

                <!-- Toast Notification -->
                <div id="toast" class="fixed bottom-6 right-6 bg-slate-800 text-white px-6 py-3 rounded-xl shadow-lg transform translate-y-20 opacity-0 transition-all duration-300">
                    <span id="toastMessage">Notification</span>
                </div>
            `;

            state.isInitialized = true;

            // Search functionality with debounce
            document.getElementById('prefixSearch').addEventListener('input', debounce(searchWords, 300));
            document.getElementById('suffixSearch').addEventListener('input', debounce(searchWords, 300));
        }

        // Search words from API
        async function searchWords() {
            const prefix = document.getElementById('prefixSearch').value.trim();
            const suffix = document.getElementById('suffixSearch').value.trim();
            const resultsGrid = document.getElementById('resultsGrid');
            const resultsCount = document.getElementById('resultsCount');

            try {
                const response = await fetch(`api.php?action=search&prefix=${encodeURIComponent(prefix)}&suffix=${encodeURIComponent(suffix)}&limit=100`);
                const result = await response.json();

                if (result.success) {
                    state.searchResults = result.words;
                    renderResults();
                    updateResultsCount(result.words.length);
                }
            } catch (error) {
                console.error('Search error:', error);
                showToast('❌ Terjadi kesalahan saat mencari kata');
            }
        }

        // Render results grid
        function renderResults() {
            const resultsGrid = document.getElementById('resultsGrid');
            const hideUsed = document.getElementById('hideUsedToggle').checked;

            if (state.searchResults.length === 0) {
                resultsGrid.innerHTML = '<div class="col-span-full text-center py-12 text-slate-500"><p>Tidak ada kata ditemukan</p></div>';
                return;
            }

            resultsGrid.innerHTML = state.searchResults.map(word => {
                const isUsed = state.usedWords.has(word);
                const usedClass = (hideUsed && isUsed) ? 'used' : '';
                const bgColor = isUsed ? 'bg-red-50' : 'bg-slate-50';
                const checkMark = isUsed ? '<span class="absolute top-1 right-1 text-red-500 text-lg">✓</span>' : '';

                return `
                    <div class="word-card ${usedClass} ${bgColor} rounded-xl p-4 text-center border border-slate-200 relative" 
                         onclick="markAsUsed('${escapeJs(word)}')"
                         data-word="${escapeHtml(word)}">
                        ${checkMark}
                        <span class="text-sm font-medium text-slate-700 break-words">${escapeHtml(word)}</span>
                    </div>
                `;
            }).join('');
        }

        // Mark word as used
        function markAsUsed(word) {
            if (state.usedWords.has(word)) return;

            state.usedWords.add(word);
            updateUsedCount();
            renderResults();

            // Send to server to persist in session
            fetch('api.php?action=exclude', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ word: word })
            }).catch(() => {}); // Silent fail - UI still works

            showToast(`✓ "${word}" ditandai sebagai terpakai`);
        }

        // Reset all used words
        function resetAll() {
            if (state.usedWords.size === 0) {
                showToast('ℹ️ Belum ada kata yang digunakan');
                return;
            }

            if (!confirm(`Reset semua ${state.usedWords.size} kata yang sudah digunakan?`)) {
                return;
            }

            state.usedWords.clear();
            updateUsedCount();
            renderResults();

            // Clear server session
            fetch('api.php?action=reset', { method: 'POST' })
                .then(() => showToast('🔄 Semua kata telah direset'))
                .catch(() => showToast('🔄 UI direset (server offline)'));
        }

        // Clear search fields
        function clearSearch() {
            document.getElementById('prefixSearch').value = '';
            document.getElementById('suffixSearch').value = '';
            state.searchResults = [];
            document.getElementById('resultsGrid').innerHTML = '<div class="col-span-full text-center py-12 text-slate-500"><p>Ketik awalan atau akhiran untuk mencari kata</p></div>';
            document.getElementById('resultsCount').textContent = '';
        }

        // Toggle hide used words
        function toggleHideUsed() {
            renderResults();
        }

        // Update used count display
        function updateUsedCount() {
            const usedCountEl = document.getElementById('usedCount');
            if (usedCountEl) {
                usedCountEl.textContent = state.usedWords.size;
            }
        }

        // Update results count display
        function updateResultsCount(count) {
            const resultsCountEl = document.getElementById('resultsCount');
            if (resultsCountEl) {
                resultsCountEl.textContent = `${count} kata ditemukan`;
            }
        }

        // Show toast notification
        function showToast(message) {
            const toast = document.getElementById('toast');
            const toastMessage = document.getElementById('toastMessage');
            toastMessage.textContent = message;
            toast.classList.remove('translate-y-20', 'opacity-0');
            setTimeout(() => {
                toast.classList.add('translate-y-20', 'opacity-0');
            }, 2500);
        }

        // Debounce helper
        function debounce(func, wait) {
            let timeout;
            return function(...args) {
                clearTimeout(timeout);
                timeout = setTimeout(() => func.apply(this, args), wait);
            };
        }

        // HTML escape helper
        function escapeHtml(text) {
            const div = document.createElement('div');
            div.textContent = text;
            return div.innerHTML;
        }

        // JS escape helper
        function escapeJs(text) {
            return text.replace(/\\/g, '\\\\').replace(/'/g, "\\'").replace(/"/g, '\\"');
        }

        // Expose functions globally
        window.searchWords = searchWords;
        window.clearSearch = clearSearch;
        window.resetAll = resetAll;
        window.markAsUsed = markAsUsed;
        window.toggleHideUsed = toggleHideUsed;
    </script>
</body>
</html>

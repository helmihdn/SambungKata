<?php session_start(); ?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sambung Kata - App</title>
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
        .word-card { transition: all 0.3s ease; }
        .word-card:hover { transform: translateY(-4px); box-shadow: 0 12px 24px -4px rgba(0,0,0,0.08); }
    </style>
</head>
<body>
    <!-- Loading -->
    <div id="loadingOverlay" class="fixed inset-0 bg-white z-50 flex items-center justify-center">
        <div class="text-center">
            <div class="w-12 h-12 border-4 border-slate-200 border-t-slate-600 rounded-full animate-spin mx-auto mb-4"></div>
            <p class="text-slate-500 text-sm">Memuat...</p>
        </div>
    </div>

    <div id="app" class="hidden"></div>

    <script>
        // Initialize app directly - no authentication required
        document.addEventListener('DOMContentLoaded', function() {
            document.getElementById('loadingOverlay').classList.add('hidden');
            document.getElementById('app').classList.remove('hidden');
            loadApp();
        });

        function loadApp() {
            document.getElementById('app').innerHTML = `
                <div class="min-h-screen">
                    <nav class="bg-white border-b border-slate-200 sticky top-0 z-50">
                        <div class="max-w-6xl mx-auto px-6 py-4">
                            <div class="flex items-center justify-between">
                                <div class="flex items-center gap-3">
                                    <span class="text-3xl">📚</span>
                                    <div>
                                        <h1 class="text-lg font-semibold text-slate-800">Sambung Kata</h1>
                                        <p class="text-xs text-slate-500">Game Kata Bahasa Indonesia</p>
                                    </div>
                                </div>
                                <button onclick="resetGame()" class="px-5 py-2.5 bg-white border border-slate-200 hover:border-slate-300 hover:text-slate-800 text-slate-600 rounded-xl transition-all text-sm font-medium">Reset Kata</button>
                            </div>
                        </div>
                    </nav>

                    <main class="max-w-6xl mx-auto px-6 py-8">
                        <div class="minimal-card p-8 mb-6">
                            <h2 class="text-xl font-semibold text-slate-800 mb-6">Cari Kata</h2>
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
                            <div class="flex gap-3">
                                <button onclick="searchWords()" class="btn-primary px-6 py-3 rounded-xl text-white font-medium text-sm">Cari</button>
                                <button onclick="clearSearch()" class="px-6 py-3 bg-white border border-slate-200 hover:bg-slate-50 rounded-xl text-slate-600 font-medium text-sm">Bersihkan</button>
                            </div>
                        </div>

                        <div class="minimal-card p-8">
                            <h3 class="text-lg font-semibold text-slate-800 mb-4">Hasil Pencarian</h3>
                            <div id="resultsGrid" class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-6 gap-3"></div>
                            <div id="emptyState" class="hidden text-center py-12">
                                <p class="text-slate-500">Ketik awalan atau akhiran untuk mencari kata</p>
                            </div>
                            <div id="resultsCount" class="hidden mt-4 pt-4 border-t border-slate-100">
                                <p class="text-sm text-slate-500">Menampilkan <span id="countDisplay" class="font-medium text-slate-700">0</span> kata</p>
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
            `;

            // Search functionality with debounce
            document.getElementById('prefixSearch').addEventListener('input', debounce(searchWords, 300));
            document.getElementById('suffixSearch').addEventListener('input', debounce(searchWords, 300));
        }

        async function searchWords() {
            const prefix = document.getElementById('prefixSearch').value.trim();
            const suffix = document.getElementById('suffixSearch').value.trim();
            const resultsGrid = document.getElementById('resultsGrid');
            const emptyState = document.getElementById('emptyState');
            const resultsCount = document.getElementById('resultsCount');
            const countDisplay = document.getElementById('countDisplay');

            try {
                const response = await fetch(`api.php?action=search&prefix=${encodeURIComponent(prefix)}&suffix=${encodeURIComponent(suffix)}&limit=100`);
                const result = await response.json();

                if (result.success && result.words.length > 0) {
                    emptyState.classList.add('hidden');
                    resultsCount.classList.remove('hidden');
                    countDisplay.textContent = result.words.length;
                    resultsGrid.innerHTML = result.words.map(word => `
                        <div class="word-card bg-slate-50 hover:bg-slate-100 rounded-xl p-4 text-center cursor-pointer border border-slate-200" onclick="copyWord('${escapeJs(word)}')">
                            <span class="text-sm font-medium text-slate-700 break-words">${escapeHtml(word)}</span>
                        </div>
                    `).join('');
                } else {
                    emptyState.classList.remove('hidden');
                    resultsCount.classList.add('hidden');
                    resultsGrid.innerHTML = '';
                }
            } catch (error) {
                console.error('Search error:', error);
                emptyState.classList.remove('hidden');
                emptyState.innerHTML = '<p class="text-red-500">Terjadi kesalahan saat mencari kata</p>';
            }
        }

        function clearSearch() {
            document.getElementById('prefixSearch').value = '';
            document.getElementById('suffixSearch').value = '';
            document.getElementById('resultsGrid').innerHTML = '';
            document.getElementById('emptyState').classList.remove('hidden');
            document.getElementById('resultsCount').classList.add('hidden');
            document.getElementById('emptyState').innerHTML = '<p class="text-slate-500">Ketik awalan atau akhiran untuk mencari kata</p>';
        }

        function resetGame() {
            if (confirm('Reset semua kata yang sudah digunakan?')) {
                fetch('api.php?action=reset', { method: 'POST' })
                    .then(() => {
                        alert('Game telah direset!');
                        clearSearch();
                    })
                    .catch(() => alert('Gagal mereset game'));
            }
        }

        function copyWord(word) {
            navigator.clipboard.writeText(word).then(() => {
                // Optional: Show toast notification
            }).catch(err => console.error('Failed to copy:', err));
        }

        function debounce(func, wait) {
            let timeout;
            return function(...args) {
                clearTimeout(timeout);
                timeout = setTimeout(() => func.apply(this, args), wait);
            };
        }

        function escapeHtml(text) {
            const div = document.createElement('div');
            div.textContent = text;
            return div.innerHTML;
        }

        function escapeJs(text) {
            return text.replace(/\\/g, '\\\\').replace(/'/g, "\\'").replace(/"/g, '\\"');
        }

        // Expose functions globally
        window.searchWords = searchWords;
        window.clearSearch = clearSearch;
        window.resetGame = resetGame;
        window.copyWord = copyWord;
    </script>
</body>
</html>

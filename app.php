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
        async function checkAuth() {
            try {
                const response = await fetch('auth_api.php?action=check');
                const result = await response.json();
                if (!result.logged_in) { window.location.href = 'index.php'; return; }
                window.currentUser = result.user;
                document.getElementById('loadingOverlay').classList.add('hidden');
                document.getElementById('app').classList.remove('hidden');
                if (result.user.role === 'admin') {
                    const resp = await fetch('admin_dashboard.php');
                    document.getElementById('app').innerHTML = await resp.text();
                    if (window.initializeAdminDashboard) window.initializeAdminDashboard();
                } else {
                    loadUserApp();
                }
            } catch (error) { window.location.href = 'index.php'; }
        }
        
        function loadUserApp() {
            document.getElementById('app').innerHTML = `
                <div class="min-h-screen">
                    <nav class="bg-white border-b border-slate-200 sticky top-0 z-50">
                        <div class="max-w-6xl mx-auto px-6 py-4">
                            <div class="flex items-center justify-between">
                                <div class="flex items-center gap-3">
                                    <span class="text-3xl">📚</span>
                                    <div>
                                        <h1 class="text-lg font-semibold text-slate-800">Sambung Kata</h1>
                                        <p class="text-xs text-slate-500">Halo, ${window.currentUser.username}!</p>
                                    </div>
                                </div>
                                <button onclick="logout()" class="px-5 py-2.5 bg-white border border-slate-200 hover:border-red-300 hover:text-red-600 text-slate-600 rounded-xl transition-all text-sm font-medium">Logout</button>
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
                                <button onclick="showReportModal()" class="ml-auto px-6 py-3 bg-white border border-slate-200 hover:bg-slate-50 rounded-xl text-slate-600 font-medium text-sm">🚨 Report Kata</button>
                            </div>
                        </div>
                        
                        <div class="minimal-card p-8">
                            <h3 class="text-lg font-semibold text-slate-800 mb-4">Hasil Pencarian</h3>
                            <div id="resultsGrid" class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-6 gap-3"></div>
                            <div id="emptyState" class="hidden text-center py-12">
                                <p class="text-slate-500">Ketik awalan atau akhiran untuk mencari kata</p>
                            </div>
                        </div>
                    </main>
                </div>
                
                <!-- Report Modal -->
                <div id="reportModal" class="hidden fixed inset-0 bg-black/20 backdrop-blur-sm z-50 flex items-center justify-center p-4">
                    <div class="minimal-card p-8 max-w-md w-full">
                        <h3 class="text-lg font-semibold text-slate-800 mb-4">Report Kata</h3>
                        <form id="reportForm" class="space-y-4">
                            <div>
                                <label class="block text-sm font-medium text-slate-700 mb-2">Kata</label>
                                <input type="text" id="reportWord" required class="input-field w-full px-4 py-3" placeholder="Kata yang bermasalah">
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-slate-700 mb-2">Jenis Masalah</label>
                                <select id="reportType" class="input-field w-full px-4 py-3">
                                    <option value="incorrect">Kata Salah</option>
                                    <option value="missing">Kata Hilang</option>
                                    <option value="other">Lainnya</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-slate-700 mb-2">Deskripsi</label>
                                <textarea id="reportDesc" required rows="3" class="input-field w-full px-4 py-3 resize-none" placeholder="Jelaskan masalah..."></textarea>
                            </div>
                            <div id="reportMessage" class="hidden p-4 rounded-xl text-sm font-medium"></div>
                            <div class="flex gap-3">
                                <button type="submit" class="flex-1 btn-primary py-3 rounded-xl text-white font-medium text-sm">Kirim Report</button>
                                <button type="button" onclick="closeReportModal()" class="flex-1 py-3 bg-slate-100 hover:bg-slate-200 rounded-xl text-slate-600 font-medium text-sm">Batal</button>
                            </div>
                        </form>
                    </div>
                </div>
            `;
            
            // Search functionality
            document.getElementById('prefixSearch').addEventListener('input', debounce(searchWords, 300));
            document.getElementById('suffixSearch').addEventListener('input', debounce(searchWords, 300));
        }
        
        async function searchWords() {
            const prefix = document.getElementById('prefixSearch').value.trim();
            const suffix = document.getElementById('suffixSearch').value.trim();
            const resultsGrid = document.getElementById('resultsGrid');
            const emptyState = document.getElementById('emptyState');
            
            try {
                const response = await fetch(`api.php?action=search&prefix=${encodeURIComponent(prefix)}&suffix=${encodeURIComponent(suffix)}&limit=100`);
                const result = await response.json();
                
                if (result.success && result.words.length > 0) {
                    emptyState.classList.add('hidden');
                    resultsGrid.innerHTML = result.words.slice(0, 100).map(word => `
                        <div class="word-card bg-slate-50 hover:bg-slate-100 rounded-xl p-4 text-center cursor-pointer border border-slate-200">
                            <span class="text-sm font-medium text-slate-700 break-words">${word}</span>
                        </div>
                    `).join('');
                } else {
                    emptyState.classList.remove('hidden');
                    resultsGrid.innerHTML = '';
                }
            } catch (error) {
                console.error('Search error:', error);
            }
        }
        
        function clearSearch() {
            document.getElementById('prefixSearch').value = '';
            document.getElementById('suffixSearch').value = '';
            document.getElementById('resultsGrid').innerHTML = '';
            document.getElementById('emptyState').classList.remove('hidden');
        }
        
        function debounce(func, wait) {
            let timeout;
            return function(...args) {
                clearTimeout(timeout);
                timeout = setTimeout(() => func.apply(this, args), wait);
            };
        }
        
        function showReportModal() { document.getElementById('reportModal').classList.remove('hidden'); }
        function closeReportModal() { document.getElementById('reportModal').classList.add('hidden'); }
        
        document.getElementById('reportForm').addEventListener('submit', async (e) => {
            e.preventDefault();
            const word = document.getElementById('reportWord').value;
            const issueType = document.getElementById('reportType').value;
            const description = document.getElementById('reportDesc').value;
            const msgDiv = document.getElementById('reportMessage');
            
            try {
                const response = await fetch('auth_api.php?action=submit_report', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ word, issue_type: issueType, description })
                });
                const result = await response.json();
                
                if (result.success) {
                    msgDiv.className = 'p-4 rounded-xl text-sm font-medium bg-green-50 text-green-600';
                    msgDiv.textContent = 'Report berhasil dikirim!';
                    msgDiv.classList.remove('hidden');
                    setTimeout(() => { closeReportModal(); document.getElementById('reportForm').reset(); msgDiv.classList.add('hidden'); }, 2000);
                } else {
                    msgDiv.className = 'p-4 rounded-xl text-sm font-medium bg-red-50 text-red-600';
                    msgDiv.textContent = result.error;
                    msgDiv.classList.remove('hidden');
                }
            } catch (error) {
                msgDiv.className = 'p-4 rounded-xl text-sm font-medium bg-red-50 text-red-600';
                msgDiv.textContent = 'Terjadi kesalahan';
                msgDiv.classList.remove('hidden');
            }
        });
        
        async function logout() {
            if (!confirm('Logout?')) return;
            await fetch('auth_api.php?action=logout', { method: 'POST' });
            window.location.href = 'index.php';
        }
        
        // Add missing functions for admin dashboard
        async function loadRequests() {
            try {
                const response = await fetch('auth_api.php?action=requests');
                const result = await response.json();
                const list = document.getElementById('requestsList');
                
                if (result.success && result.requests.length > 0) {
                    list.innerHTML = result.requests.map(req => `
                        <div class="bg-slate-50 rounded-xl p-5 border border-slate-200">
                            <div class="flex justify-between items-start mb-3">
                                <div>
                                    <p class="font-medium text-slate-800">${escapeHtml(req.username)}</p>
                                    <p class="text-sm text-slate-500">${escapeHtml(req.email)}</p>
                                </div>
                                <span class="px-3 py-1 rounded-full text-xs font-medium ${req.status === 'pending' ? 'bg-yellow-100 text-yellow-700' : req.status === 'approved' ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700'}">${req.status}</span>
                            </div>
                            <p class="text-sm text-slate-600 mb-4">${escapeHtml(req.reason)}</p>
                            <p class="text-xs text-slate-400 mb-3">${req.created_at}</p>
                            ${req.status === 'pending' ? `
                                <div class="flex gap-2">
                                    <button onclick="approveRequest(${req.id})" class="px-4 py-2 bg-green-600 hover:bg-green-700 text-white rounded-lg text-sm font-medium transition-colors">Approve</button>
                                    <button onclick="rejectRequest(${req.id})" class="px-4 py-2 bg-white border border-slate-200 hover:bg-red-50 hover:border-red-300 hover:text-red-600 rounded-lg text-sm font-medium transition-colors">Reject</button>
                                </div>
                            ` : ''}
                        </div>
                    `).join('');
                } else {
                    list.innerHTML = '<div class="text-center py-12 text-slate-500">Tidak ada request</div>';
                }
            } catch (error) { console.error('Failed to load requests:', error); }
        }
        
        async function loadReports() {
            try {
                const response = await fetch('auth_api.php?action=reports');
                const result = await response.json();
                const list = document.getElementById('reportsList');
                
                if (result.success && result.reports.length > 0) {
                    list.innerHTML = result.reports.map(rep => `
                        <div class="bg-slate-50 rounded-xl p-5 border border-slate-200">
                            <div class="flex justify-between items-start mb-3">
                                <div>
                                    <p class="font-medium text-slate-800">"${escapeHtml(rep.word)}"</p>
                                    <p class="text-sm text-slate-500">oleh: ${escapeHtml(rep.username)}</p>
                                </div>
                                <span class="px-3 py-1 rounded-full text-xs font-medium ${rep.status === 'pending' ? 'bg-yellow-100 text-yellow-700' : rep.status === 'resolved' ? 'bg-green-100 text-green-700' : 'bg-blue-100 text-blue-700'}">${rep.status}</span>
                            </div>
                            <p class="text-sm text-slate-600 mb-2">${escapeHtml(rep.description)}</p>
                            <p class="text-xs text-slate-400 mb-3">${rep.created_at}</p>
                            ${rep.admin_notes ? `<p class="text-sm text-slate-500 bg-white rounded-lg p-3 mb-3"><strong>Notes:</strong> ${escapeHtml(rep.admin_notes)}</p>` : ''}
                            ${rep.status === 'pending' ? `
                                <div class="flex gap-2">
                                    <button onclick="updateReportStatus(${rep.id}, 'resolved')" class="px-4 py-2 bg-green-600 hover:bg-green-700 text-white rounded-lg text-sm font-medium transition-colors">Resolve</button>
                                    <button onclick="updateReportStatus(${rep.id}, 'reviewed')" class="px-4 py-2 bg-white border border-slate-200 hover:bg-slate-100 rounded-lg text-sm font-medium transition-colors">Mark Reviewed</button>
                                </div>
                            ` : ''}
                        </div>
                    `).join('');
                } else {
                    list.innerHTML = '<div class="text-center py-12 text-slate-500">Tidak ada reports</div>';
                }
            } catch (error) { console.error('Failed to load reports:', error); }
        }
        
        async function approveRequest(requestId) {
            if (!confirm('Approve request ini?')) return;
            const response = await fetch('auth_api.php?action=approve_request', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ request_id: requestId })
            });
            const result = await response.json();
            if (result.success) { loadRequests(); loadDashboardStats(); }
            else { alert(result.error); }
        }
        
        async function rejectRequest(requestId) {
            if (!confirm('Reject request ini?')) return;
            const response = await fetch('auth_api.php?action=reject_request', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ request_id: requestId })
            });
            const result = await response.json();
            if (result.success) { loadRequests(); loadDashboardStats(); }
            else { alert(result.error); }
        }
        
        async function updateReportStatus(reportId, status) {
            const notes = prompt('Catatan admin (opsional):') || '';
            const response = await fetch('auth_api.php?action=update_report', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ report_id: reportId, status, admin_notes: notes })
            });
            const result = await response.json();
            if (result.success) { loadReports(); loadDashboardStats(); }
            else { alert(result.error); }
        }
        
        function escapeHtml(text) {
            const div = document.createElement('div');
            div.textContent = text;
            return div.innerHTML;
        }
        
        window.loadRequests = loadRequests;
        window.loadReports = loadReports;
        window.approveRequest = approveRequest;
        window.rejectRequest = rejectRequest;
        window.updateReportStatus = updateReportStatus;
        window.searchWords = searchWords;
        window.clearSearch = clearSearch;
        window.showReportModal = showReportModal;
        window.closeReportModal = closeReportModal;
        window.logout = logout;
        
        checkAuth();
    </script>
</body>
</html>

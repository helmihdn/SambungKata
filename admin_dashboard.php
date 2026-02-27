<!DOCTYPE html>
<div id="adminDashboard" class="min-h-screen bg-gradient-to-br from-slate-50 via-white to-slate-100">
    <!-- Top Navigation -->
    <nav class="bg-white border-b border-slate-200 sticky top-0 z-50">
        <div class="max-w-7xl mx-auto px-6 py-4">
            <div class="flex items-center justify-between">
                <div class="flex items-center gap-4">
                    <span class="text-3xl">👑</span>
                    <div>
                        <h1 class="text-lg font-semibold text-slate-800">Admin Dashboard</h1>
                        <p class="text-xs text-slate-500">Panel Kendali Pusat</p>
                    </div>
                </div>
                <div class="flex items-center gap-6">
                    <div class="text-right">
                        <p class="text-xs text-slate-500">Halo,</p>
                        <p class="text-sm font-medium text-slate-800" id="adminUsername">Admin</p>
                    </div>
                    <button onclick="logout()" class="px-5 py-2.5 bg-white border border-slate-200 hover:border-red-300 hover:text-red-600 text-slate-600 rounded-xl transition-all text-sm font-medium">
                        Logout
                    </button>
                </div>
            </div>
        </div>
    </nav>

    <!-- Stats Grid -->
    <div class="max-w-7xl mx-auto px-6 py-8">
        <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-8">
            <div class="bg-white rounded-2xl p-6 border border-slate-200 subtle-shadow">
                <div class="flex items-center justify-between mb-3">
                    <span class="text-2xl">👥</span>
                    <span class="text-xs text-slate-400 font-medium">TOTAL USERS</span>
                </div>
                <p class="text-3xl font-bold text-slate-800" id="statTotalUsers">0</p>
                <p class="text-xs text-slate-500 mt-1"><span id="statActiveUsers" class="font-medium text-green-600">0</span> aktif</p>
            </div>
            
            <div class="bg-white rounded-2xl p-6 border border-slate-200 subtle-shadow">
                <div class="flex items-center justify-between mb-3">
                    <span class="text-2xl">📬</span>
                    <span class="text-xs text-slate-400 font-medium">REQUEST AKUN</span>
                </div>
                <p class="text-3xl font-bold text-slate-800" id="statPendingRequests">0</p>
                <p class="text-xs text-slate-500 mt-1"><span id="statTotalRequests">0</span> total</p>
            </div>
            
            <div class="bg-white rounded-2xl p-6 border border-slate-200 subtle-shadow">
                <div class="flex items-center justify-between mb-3">
                    <span class="text-2xl">🚨</span>
                    <span class="text-xs text-slate-400 font-medium">REPORT</span>
                </div>
                <p class="text-3xl font-bold text-slate-800" id="statPendingReports">0</p>
                <p class="text-xs text-slate-500 mt-1"><span id="statResolvedReports" class="font-medium text-green-600">0</span> selesai</p>
            </div>
            
            <div class="bg-white rounded-2xl p-6 border border-slate-200 subtle-shadow">
                <div class="flex items-center justify-between mb-3">
                    <span class="text-2xl">✅</span>
                    <span class="text-xs text-slate-400 font-medium">STATUS</span>
                </div>
                <p class="text-lg font-bold text-green-600">Online</p>
                <p class="text-xs text-slate-500 mt-1">System ready</p>
            </div>
        </div>

        <!-- Tabs -->
        <div class="flex gap-1 mb-6 bg-slate-100 rounded-xl p-1 w-fit">
            <button class="tab-btn active px-5 py-2.5 text-sm font-medium rounded-lg bg-white text-slate-800 shadow-sm" data-tab="users">
                Users
            </button>
            <button class="tab-btn px-5 py-2.5 text-sm font-medium rounded-lg text-slate-500 hover:text-slate-700" data-tab="requests">
                Request Akun
            </button>
            <button class="tab-btn px-5 py-2.5 text-sm font-medium rounded-lg text-slate-500 hover:text-slate-700" data-tab="reports">
                Reports
            </button>
            <button class="tab-btn px-5 py-2.5 text-sm font-medium rounded-lg text-slate-500 hover:text-slate-700" data-tab="create">
                Buat User
            </button>
        </div>

        <!-- Tab Contents -->
        <!-- Users Tab -->
        <div id="usersTab" class="tab-content">
            <div class="bg-white rounded-2xl border border-slate-200 subtle-shadow overflow-hidden">
                <div class="p-6 border-b border-slate-100">
                    <h3 class="text-lg font-semibold text-slate-800">Daftar Users</h3>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead class="bg-slate-50">
                            <tr class="text-left text-xs font-medium text-slate-500 uppercase tracking-wider">
                                <th class="px-6 py-4">Username</th>
                                <th class="px-6 py-4">Email</th>
                                <th class="px-6 py-4">Role</th>
                                <th class="px-6 py-4">Status</th>
                                <th class="px-6 py-4">Last Login</th>
                                <th class="px-6 py-4">Aksi</th>
                            </tr>
                        </thead>
                        <tbody id="usersTableBody" class="divide-y divide-slate-100">
                            <tr><td colspan="6" class="py-12 text-center text-slate-500">Memuat data...</td></tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Requests Tab -->
        <div id="requestsTab" class="tab-content hidden">
            <div class="bg-white rounded-2xl border border-slate-200 subtle-shadow p-6">
                <h3 class="text-lg font-semibold text-slate-800 mb-6">Request Pembuatan Akun</h3>
                <div id="requestsList" class="space-y-3">
                    <div class="text-center py-12 text-slate-500">Memuat request...</div>
                </div>
            </div>
        </div>

        <!-- Reports Tab -->
        <div id="reportsTab" class="tab-content hidden">
            <div class="bg-white rounded-2xl border border-slate-200 subtle-shadow p-6">
                <h3 class="text-lg font-semibold text-slate-800 mb-6">Report dari Users</h3>
                <div id="reportsList" class="space-y-3">
                    <div class="text-center py-12 text-slate-500">Memuat reports...</div>
                </div>
            </div>
        </div>

        <!-- Create User Tab -->
        <div id="createTab" class="tab-content hidden">
            <div class="bg-white rounded-2xl border border-slate-200 subtle-shadow p-8 max-w-2xl">
                <h3 class="text-lg font-semibold text-slate-800 mb-6">Buat User Baru</h3>
                <form id="createUserForm" class="space-y-5">
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-2">Username</label>
                        <input type="text" id="newUsername" required class="input-field w-full px-4 py-3 rounded-xl text-slate-800" placeholder="Username">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-2">Email</label>
                        <input type="email" id="newEmail" required class="input-field w-full px-4 py-3 rounded-xl text-slate-800" placeholder="email@example.com">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-2">Password</label>
                        <input type="password" id="newPassword" required class="input-field w-full px-4 py-3 rounded-xl text-slate-800" placeholder="Password">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-2">Role</label>
                        <select id="newRole" class="input-field w-full px-4 py-3 rounded-xl text-slate-800">
                            <option value="user">User</option>
                            <option value="admin">Admin</option>
                        </select>
                    </div>
                    <div id="createUserMessage" class="hidden p-4 rounded-xl"></div>
                    <button type="submit" class="btn-primary w-full py-4 rounded-xl text-white font-medium">
                        Buat User
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<style>
.input-field {
    background: #fafafa;
    border: 1px solid #e5e7eb;
    border-radius: 12px;
    transition: all 0.2s ease;
}
.input-field:focus {
    background: #ffffff;
    border-color: #94a3b8;
    box-shadow: 0 0 0 3px rgba(148, 163, 184, 0.1);
    outline: none;
}
.btn-primary {
    background: linear-gradient(135deg, #475569 0%, #334155 100%);
    transition: all 0.3s ease;
    box-shadow: 0 2px 8px -1px rgba(0, 0, 0, 0.08);
}
.btn-primary:hover {
    transform: translateY(-1px);
    box-shadow: 0 4px 16px -2px rgba(0, 0, 0, 0.12);
}
.subtle-shadow {
    box-shadow: 0 1px 3px rgba(0, 0, 0, 0.04);
}
</style>

<script>
async function initializeAdminDashboard() {
    try {
        const checkResponse = await fetch('auth_api.php?action=check');
        const checkResult = await checkResponse.json();
        
        if (!checkResult.logged_in || checkResult.user.role !== 'admin') {
            window.location.href = 'index.php';
            return;
        }
        
        currentUser = checkResult.user;
        document.getElementById('adminUsername').textContent = currentUser.username;
        
        await loadDashboardStats();
        await loadUsers();
        setupTabs();
    } catch (error) {
        console.error('Dashboard init error:', error);
    }
}

async function loadDashboardStats() {
    try {
        const response = await fetch('auth_api.php?action=dashboard');
        const result = await response.json();
        
        if (result.success) {
            const stats = result.stats;
            document.getElementById('statTotalUsers').textContent = stats.total_users;
            document.getElementById('statActiveUsers').textContent = stats.active_users;
            document.getElementById('statTotalRequests').textContent = stats.total_requests;
            document.getElementById('statPendingRequests').textContent = stats.pending_requests;
            document.getElementById('statPendingReports').textContent = stats.pending_reports;
            document.getElementById('statResolvedReports').textContent = stats.resolved_reports;
        }
    } catch (error) {
        console.error('Failed to load stats:', error);
    }
}

async function loadUsers() {
    try {
        const response = await fetch('auth_api.php?action=users');
        const result = await response.json();
        
        if (result.success) {
            const tbody = document.getElementById('usersTableBody');
            tbody.innerHTML = result.users.map(user => `
                <tr class="hover:bg-slate-50 transition-colors">
                    <td class="px-6 py-4">
                        <div>
                            <p class="font-medium text-slate-800">${escapeHtml(user.username)}</p>
                            <p class="text-xs text-slate-400">#${user.id}</p>
                        </div>
                    </td>
                    <td class="px-6 py-4 text-slate-600">${escapeHtml(user.email)}</td>
                    <td class="px-6 py-4">
                        <span class="px-3 py-1 rounded-full text-xs font-medium ${user.role === 'admin' ? 'bg-purple-100 text-purple-700' : 'bg-blue-100 text-blue-700'}">
                            ${user.role}
                        </span>
                    </td>
                    <td class="px-6 py-4">
                        <span class="px-3 py-1 rounded-full text-xs font-medium ${user.is_active ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700'}">
                            ${user.is_active ? 'Aktif' : 'Nonaktif'}
                        </span>
                    </td>
                    <td class="px-6 py-4 text-slate-500 text-xs">${user.last_login || '-'}</td>
                    <td class="px-6 py-4">
                        <div class="flex gap-2">
                            ${user.role !== 'admin' ? `
                                <button onclick="toggleUserStatus(${user.id})" class="px-3 py-1.5 text-xs rounded-lg ${user.is_active ? 'bg-yellow-100 text-yellow-700 hover:bg-yellow-200' : 'bg-green-100 text-green-700 hover:bg-green-200'} transition-colors font-medium">
                                    ${user.is_active ? 'Pause' : 'Activate'}
                                </button>
                                <button onclick="deleteUser(${user.id})" class="px-3 py-1.5 text-xs rounded-lg bg-red-100 text-red-700 hover:bg-red-200 transition-colors font-medium">
                                    Delete
                                </button>
                            ` : '<span class="text-xs text-slate-400">Admin</span>'}
                        </div>
                    </td>
                </tr>
            `).join('');
        }
    } catch (error) {
        console.error('Failed to load users:', error);
    }
}

async function toggleUserStatus(userId) {
    if (!confirm('Toggle status user ini?')) return;
    try {
        const response = await fetch('auth_api.php?action=toggle_user', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ user_id: userId })
        });
        const result = await response.json();
        if (result.success) { await loadUsers(); await loadDashboardStats(); }
        else { alert(result.error); }
    } catch (error) { alert('Error: ' + error.message); }
}

async function deleteUser(userId) {
    if (!confirm('Hapus user ini?')) return;
    try {
        const response = await fetch('auth_api.php?action=delete_user', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ user_id: userId })
        });
        const result = await response.json();
        if (result.success) { await loadUsers(); await loadDashboardStats(); }
        else { alert(result.error); }
    } catch (error) { alert('Error: ' + error.message); }
}

function setupTabs() {
    document.querySelectorAll('.tab-btn').forEach(btn => {
        btn.addEventListener('click', () => {
            document.querySelectorAll('.tab-btn').forEach(b => {
                b.classList.remove('active', 'bg-white', 'text-slate-800', 'shadow-sm');
                b.classList.add('text-slate-500', 'hover:text-slate-700');
            });
            btn.classList.add('active', 'bg-white', 'text-slate-800', 'shadow-sm');
            btn.classList.remove('text-slate-500', 'hover:text-slate-700');
            
            const tabName = btn.dataset.tab;
            document.querySelectorAll('.tab-content').forEach(content => content.classList.add('hidden'));
            document.getElementById(tabName + 'Tab').classList.remove('hidden');
            
            if (tabName === 'requests') loadRequests();
            if (tabName === 'reports') loadReports();
        });
    });
}

function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

async function logout() {
    if (!confirm('Logout dari dashboard?')) return;
    await fetch('auth_api.php?action=logout', { method: 'POST' });
    window.location.href = 'index.php';
}

window.initializeAdminDashboard = initializeAdminDashboard;
window.loadUsers = loadUsers;
window.toggleUserStatus = toggleUserStatus;
window.deleteUser = deleteUser;
window.logout = logout;
</script>

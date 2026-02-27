<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Request Account - Sambung Kata</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Playfair+Display:wght@600;700&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
            background: linear-gradient(135deg, #f8fafc 0%, #ffffff 50%, #f1f5f9 100%);
        }
        .serif { font-family: 'Playfair Display', serif; }
        .minimal-card {
            background: #ffffff;
            border-radius: 24px;
            box-shadow: 0 4px 24px -1px rgba(0, 0, 0, 0.04), 0 2px 8px -1px rgba(0, 0, 0, 0.02);
            border: 1px solid rgba(0, 0, 0, 0.04);
        }
        .info-card {
            background: linear-gradient(135deg, #f8fafc 0%, #f1f5f9 100%);
            border-radius: 16px;
            border: 1px solid #e2e8f0;
        }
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
        .text-gradient {
            background: linear-gradient(135deg, #1e293b 0%, #475569 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }
    </style>
</head>
<body class="min-h-screen flex items-center justify-center p-6">
    <div class="w-full max-w-lg">
        <!-- Header -->
        <div class="text-center mb-8">
            <a href="index.php" class="inline-flex items-center gap-2 text-sm text-slate-500 hover:text-slate-700 mb-6 transition-colors">
                <span>←</span> Kembali ke Login
            </a>
            <h1 class="text-3xl serif font-bold text-gradient mb-2">Request Account</h1>
            <p class="text-slate-500 font-light">Ajukan permintaan pembuatan akun</p>
        </div>
        
        <!-- Info Card -->
        <div class="info-card p-6 mb-6">
            <div class="flex items-start gap-4">
                <span class="text-2xl">ℹ️</span>
                <div>
                    <h3 class="text-slate-800 font-semibold mb-2 text-sm">Bagaimana Cara Kerjanya?</h3>
                    <ol class="text-slate-600 text-sm space-y-1.5 list-decimal list-inside font-light">
                        <li>Isi formulir dengan data yang valid</li>
                        <li>Admin akan meninjau request Anda</li>
                        <li>Jika disetujui, Anda akan mendapatkan akun</li>
                        <li>Login dengan kredensial yang diberikan</li>
                    </ol>
                </div>
            </div>
        </div>
        
        <!-- Request Form -->
        <div class="minimal-card p-10">
            <form id="requestForm" class="space-y-5">
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-2">Username yang Diinginkan</label>
                    <input type="text" id="username" required minlength="3" maxlength="50"
                        class="input-field w-full px-4 py-3.5 text-slate-800 placeholder-slate-400"
                        placeholder="johndoe">
                    <p class="text-xs text-slate-400 mt-1.5">Min 3 karakter, hanya huruf dan angka</p>
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-2">Email Aktif</label>
                    <input type="email" id="email" required
                        class="input-field w-full px-4 py-3.5 text-slate-800 placeholder-slate-400"
                        placeholder="nama@email.com">
                    <p class="text-xs text-slate-400 mt-1.5">Email untuk notifikasi</p>
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-2">Alasan Request</label>
                    <textarea id="reason" required rows="4"
                        class="input-field w-full px-4 py-3.5 text-slate-800 placeholder-slate-400 resize-none"
                        placeholder="Jelaskan mengapa Anda ingin menggunakan Sambung Kata..."></textarea>
                    <p class="text-xs text-slate-400 mt-1.5">Minimal 20 karakter</p>
                </div>
                
                <div id="errorMessage" class="hidden p-4 rounded-xl bg-red-50 text-red-600 text-sm font-medium"></div>
                <div id="successMessage" class="hidden p-4 rounded-xl bg-green-50 text-green-600 text-sm font-medium"></div>
                
                <button type="submit" 
                    class="btn-primary w-full py-4 rounded-xl text-white font-medium text-sm">
                    Kirim Request
                </button>
            </form>
        </div>
        
        <!-- Footer -->
        <p class="text-center text-slate-400 text-xs mt-8">
            &copy; <?php echo date('Y'); ?> Sambung Kata
        </p>
    </div>
    
    <script>
        document.getElementById('requestForm').addEventListener('submit', async (e) => {
            e.preventDefault();
            
            const username = document.getElementById('username').value;
            const email = document.getElementById('email').value;
            const reason = document.getElementById('reason').value;
            const errorDiv = document.getElementById('errorMessage');
            const successDiv = document.getElementById('successMessage');
            const submitBtn = e.target.querySelector('button[type="submit"]');
            
            errorDiv.classList.add('hidden');
            successDiv.classList.add('hidden');
            submitBtn.disabled = true;
            submitBtn.innerHTML = 'Mengirim...';
            submitBtn.style.opacity = '0.7';
            
            try {
                const response = await fetch('auth_api.php?action=request_account', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ username, email, reason })
                });
                
                const result = await response.json();
                
                if (result.success) {
                    successDiv.innerHTML = `
                        <strong>✅ Request Berhasil Dikirim!</strong><br>
                        Terima kasih telah mengajukan request. Admin akan meninjau permintaan Anda.
                        <a href="index.php" class="text-slate-700 font-medium underline mt-2 inline-block">← Kembali ke Login</a>
                    `;
                    successDiv.classList.remove('hidden');
                    e.target.reset();
                    submitBtn.classList.add('hidden');
                } else {
                    errorDiv.textContent = result.error || 'Request gagal';
                    errorDiv.classList.remove('hidden');
                    submitBtn.disabled = false;
                    submitBtn.innerHTML = 'Kirim Request';
                    submitBtn.style.opacity = '1';
                }
            } catch (error) {
                errorDiv.textContent = 'Terjadi kesalahan. Pastikan server berjalan.';
                errorDiv.classList.remove('hidden');
                submitBtn.disabled = false;
                submitBtn.innerHTML = 'Kirim Request';
                submitBtn.style.opacity = '1';
            }
        });
    </script>
</body>
</html>

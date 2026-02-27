<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sambung Kata - Login</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Playfair+Display:wght@600;700&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
            background: linear-gradient(135deg, #f8fafc 0%, #ffffff 50%, #f1f5f9 100%);
        }
        
        .serif {
            font-family: 'Playfair Display', serif;
        }
        
        .minimal-card {
            background: #ffffff;
            border-radius: 24px;
            box-shadow: 0 4px 24px -1px rgba(0, 0, 0, 0.04),
                        0 2px 8px -1px rgba(0, 0, 0, 0.02);
            border: 1px solid rgba(0, 0, 0, 0.04);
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
        
        .btn-primary:active {
            transform: translateY(0);
        }
        
        .text-gradient {
            background: linear-gradient(135deg, #1e293b 0%, #475569 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }
        
        .accent-dot {
            width: 8px;
            height: 8px;
            background: linear-gradient(135deg, #94a3b8 0%, #64748b 100%);
            border-radius: 50%;
            display: inline-block;
        }
        
        .subtle-shadow {
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.02);
        }
        
        .hover-lift {
            transition: transform 0.2s ease, box-shadow 0.2s ease;
        }
        
        .hover-lift:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 24px -4px rgba(0, 0, 0, 0.08);
        }
    </style>
</head>
<body class="min-h-screen flex items-center justify-center p-6">
    <div class="w-full max-w-md">
        <!-- Logo -->
        <div class="text-center mb-10">
            <div class="inline-flex items-center gap-3 mb-4">
                <span class="text-5xl">📚</span>
            </div>
            <h1 class="text-4xl serif font-bold text-gradient mb-2">Sambung Kata</h1>
            <p class="text-slate-500 font-light">Game Kata Bahasa Indonesia</p>
        </div>
        
        <!-- Login Card -->
        <div class="minimal-card p-10">
            <div class="mb-8">
                <h2 class="text-xl font-semibold text-slate-800 mb-1">Selamat Datang</h2>
                <p class="text-sm text-slate-500">Silakan masuk ke akun Anda</p>
            </div>
            
            <form id="loginForm" class="space-y-5">
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-2">Username atau Email</label>
                    <input type="text" id="username" required 
                        class="input-field w-full px-4 py-3.5 text-slate-800 placeholder-slate-400"
                        placeholder="nama@email.com">
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-2">Password</label>
                    <input type="password" id="password" required 
                        class="input-field w-full px-4 py-3.5 text-slate-800 placeholder-slate-400"
                        placeholder="••••••••">
                </div>
                
                <div id="errorMessage" class="hidden p-4 rounded-xl bg-red-50 text-red-600 text-sm font-medium"></div>
                
                <button type="submit" 
                    class="btn-primary w-full py-4 rounded-xl text-white font-medium text-sm">
                    Masuk
                </button>
            </form>
            
            <div class="mt-8 pt-6 border-t border-slate-100">
                <p class="text-center text-sm text-slate-500">
                    Belum punya akun?
                    <a href="request_account.php" class="text-slate-700 font-medium hover:underline">
                        Request Account
                    </a>
                </p>
            </div>
            
            <!-- Demo credentials -->
            <div class="mt-6 p-4 rounded-xl bg-slate-50 border border-slate-100">
                <p class="text-xs text-slate-500 mb-2 font-medium">Demo Login:</p>
                <code class="text-xs text-slate-600">Username: admin &nbsp;|&nbsp; Password: admin123</code>
            </div>
        </div>
        
        <!-- Footer -->
        <p class="text-center text-slate-400 text-xs mt-8">
            &copy; <?php echo date('Y'); ?> Sambung Kata
        </p>
    </div>
    
    <script>
        document.getElementById('loginForm').addEventListener('submit', async (e) => {
            e.preventDefault();
            
            const username = document.getElementById('username').value;
            const password = document.getElementById('password').value;
            const errorDiv = document.getElementById('errorMessage');
            const submitBtn = e.target.querySelector('button[type="submit"]');
            
            errorDiv.classList.add('hidden');
            submitBtn.disabled = true;
            submitBtn.innerHTML = 'Memproses...';
            submitBtn.style.opacity = '0.7';
            
            try {
                const response = await fetch('auth_api.php?action=login', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ username, password })
                });
                
                const result = await response.json();
                
                if (result.success) {
                    window.location.href = 'app.php';
                } else {
                    errorDiv.textContent = result.error || 'Login gagal';
                    errorDiv.classList.remove('hidden');
                    submitBtn.disabled = false;
                    submitBtn.innerHTML = 'Masuk';
                    submitBtn.style.opacity = '1';
                }
            } catch (error) {
                errorDiv.textContent = 'Terjadi kesalahan. Pastikan server berjalan.';
                errorDiv.classList.remove('hidden');
                submitBtn.disabled = false;
                submitBtn.innerHTML = 'Masuk';
                submitBtn.style.opacity = '1';
            }
        });
        
        // Check if already logged in
        (async () => {
            try {
                const response = await fetch('auth_api.php?action=check');
                const result = await response.json();
                if (result.logged_in) {
                    window.location.href = 'app.php';
                }
            } catch (e) {}
        })();
    </script>
</body>
</html>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="robots" content="noindex,nofollow">
<title>Admin sign in · SwiftKudi</title>
<link rel="icon" href="{{ asset('favicon.svg') }}">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<style>
*{box-sizing:border-box}
body{margin:0;min-height:100vh;display:flex;align-items:center;justify-content:center;padding:24px 16px;background:#f3f4f8;font-family:-apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,Helvetica,Arial,sans-serif;color:#111827}
.card{width:100%;max-width:420px;background:#fff;border:1px solid #e5e7eb;border-radius:20px;padding:36px 32px;box-shadow:0 20px 45px -20px rgba(79,70,229,.25)}
.brand{display:flex;align-items:center;gap:10px;font-weight:700;font-size:18px;margin-bottom:26px}
.brand span{width:38px;height:38px;border-radius:12px;display:grid;place-items:center;color:#fff;background:linear-gradient(135deg,#4f46e5,#9333ea)}
h1{font-size:24px;margin:0 0 6px}
p.lead{margin:0 0 26px;color:#6b7280;font-size:14px}
label{display:block;font-size:14px;font-weight:600;margin-bottom:10px}
.field{position:relative;margin-bottom:20px}
.field i{position:absolute;left:16px;top:50%;transform:translateY(-50%);color:#9ca3af}
input[type=email],input[type=password]{width:100%;padding:14px 16px 14px 44px;background:#f9fafb;border:1px solid #e5e7eb;border-radius:12px;font-size:15px;color:#111827;outline:none;transition:.15s}
input:focus{border-color:#6366f1;box-shadow:0 0 0 3px rgba(99,102,241,.25)}
.remember{display:flex;align-items:center;gap:10px;font-size:14px;color:#4b5563;margin:4px 0 24px;font-weight:400}
.remember input{width:18px;height:18px;accent-color:#4f46e5}
button{width:100%;padding:14px;border:0;border-radius:12px;color:#fff;font-weight:600;font-size:15px;cursor:pointer;background:linear-gradient(90deg,#4f46e5,#9333ea);box-shadow:0 10px 22px -8px rgba(99,102,241,.6);transition:.15s}
button:hover{transform:scale(1.02)}
.error{background:#fef2f2;color:#b91c1c;border:1px solid #fecaca;border-radius:12px;padding:12px 14px;font-size:14px;margin-bottom:20px}
.note{background:#eef2ff;color:#3730a3;border-radius:12px;padding:12px 14px;font-size:14px;margin-bottom:20px}
.foot{margin-top:22px;text-align:center;font-size:12px;color:#9ca3af}
</style>
</head>
<body>
<main class="card">
    <div class="brand"><span><i class="fas fa-shield-halved" aria-hidden="true"></i></span> SwiftKudi Admin</div>
    <h1>Admin sign in</h1>
    <p class="lead">For SwiftKudi administrators only.</p>
    @if(session('info'))<div class="note" role="status">{{ session('info') }}</div>@endif
    @if($errors->any())<div class="error" role="alert">{{ $errors->first() }}</div>@endif
    <form method="POST" action="{{ route('admin.login.store') }}">
        @csrf
        <label for="email">Email</label>
        <div class="field"><i class="fas fa-envelope" aria-hidden="true"></i><input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username" placeholder="admin@example.com"></div>
        <label for="password">Password</label>
        <div class="field"><i class="fas fa-lock" aria-hidden="true"></i><input id="password" type="password" name="password" required autocomplete="current-password" placeholder="••••••••"></div>
        <label class="remember" for="remember"><input id="remember" type="checkbox" name="remember"> Keep me signed in</label>
        <button type="submit"><i class="fas fa-right-to-bracket" aria-hidden="true"></i>&nbsp; Sign in</button>
    </form>
    <p class="foot">Access is logged. Members sign in on the main site.</p>
</main>
</body>
</html>

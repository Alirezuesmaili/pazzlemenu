<?php
http_response_code(404);
?>
<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>۴۰۴ | دیجی پازل</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Vazirmatn:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="icon" type="image/svg+xml" href="/assets/img/logo.svg">
<style>
  :root {
    --bg: #f5f5f7;
    --surface: #ffffff;
    --text: #1d1d1f;
    --muted: #6e6e73;
    --accent: #0071e3;
    --border: #e5e5ea;
    --radius: 16px;
  }

  * { box-sizing: border-box; }

  body {
    margin: 0;
    min-height: 100vh;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 1.5rem;
    font-family: Vazirmatn, Tahoma, sans-serif;
    background: var(--bg);
    color: var(--text);
    text-align: center;
  }

  .wrap {
    max-width: 420px;
    width: 100%;
  }

  .logo {
    width: 72px;
    height: 72px;
    margin: 0 auto 1.25rem;
    display: grid;
    place-items: center;
    background: var(--surface);
    border: 1px solid var(--border);
    border-radius: 20px;
    box-shadow: 0 8px 24px rgba(0, 0, 0, .06);
  }

  .logo svg {
    width: 40px;
    height: 40px;
  }

  h1 {
    font-size: clamp(4rem, 12vw, 6rem);
    font-weight: 800;
    color: var(--accent);
    margin: 0;
    line-height: 1;
    letter-spacing: -0.04em;
  }

  p {
    color: var(--muted);
    margin: .75rem 0 1.75rem;
    font-size: 0.95rem;
    line-height: 1.8;
  }

  a {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 11px 24px;
    border-radius: 999px;
    background: var(--accent);
    color: #fff;
    text-decoration: none;
    font-weight: 600;
    font-size: 0.88rem;
    transition: background .3s, transform .3s;
  }

  a:hover {
    background: #0077ed;
    transform: translateY(-2px);
  }

  .hint {
    margin-top: 1.5rem;
    font-size: 0.75rem;
    color: var(--muted);
  }
</style>
</head>
<body>
  <div class="wrap">
    <div class="logo">
      <svg viewBox="0 0 64 64" fill="none" xmlns="http://www.w3.org/2000/svg">
        <rect width="64" height="64" rx="14" fill="#0071e3"/>
        <path d="M20 18h24a4 4 0 0 1 4 4v6a5 5 0 1 0 0 10v6a4 4 0 0 1-4 4H20a4 4 0 0 1-4-4v-6a5 5 0 1 0 0-10v-6a4 4 0 0 1 4-4z" fill="#ffffff"/>
        <rect x="23" y="24" width="18" height="2.5" rx="1.25" fill="#0071e3"/>
        <rect x="23" y="30" width="14" height="2.5" rx="1.25" fill="#0071e3"/>
        <rect x="23" y="36" width="10" height="2.5" rx="1.25" fill="#0071e3"/>
      </svg>
    </div>

    <h1>۴۰۴</h1>
    <p>این صفحه پیدا نشد. ممکن است آدرس اشتباه باشد یا صفحه حذف شده باشد.</p>

    <a href="/">بازگشت به صفحه اصلی</a>

    <p class="hint">دیجی پازل — منوی دیجیتال رستوران و کافه</p>
  </div>
</body>
</html>
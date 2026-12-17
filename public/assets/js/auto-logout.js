'use strict';

(function () {
  const IDLE_MINUTES = 5;
  const IDLE_MS = IDLE_MINUTES * 60 * 1000;
  let timer = null;

  function logout() {
    // اگر صفحه لاگین است، کاری نکن
    if (window.location.pathname.includes('login.php')) return;
    window.location.href = 'logout.php';
  }

  function resetTimer() {
    clearTimeout(timer);
    timer = setTimeout(logout, IDLE_MS);
  }

  // رویدادهایی که فعالیت محسوب می‌شوند
  const events = ['click', 'touchstart', 'keydown', 'scroll', 'mousemove'];
  events.forEach((ev) => {
    document.addEventListener(ev, resetTimer, { passive: true });
  });

  // شروع تایمر
  resetTimer();
})();
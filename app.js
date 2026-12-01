// Тема
(function () {
    const saved = localStorage.getItem('theme');
    if (saved) document.documentElement.dataset.theme = saved;
    document.addEventListener('click', (e) => {
        if (e.target.closest('.theme-toggle')) {
            const cur = document.documentElement.dataset.theme;
            const next = cur === 'dark' ? 'light' : 'dark';
            document.documentElement.dataset.theme = next;
            localStorage.setItem('theme', next);
        }
    });
})();

// Dropdown пользователя
document.addEventListener('click', (e) => {
    const menu = document.querySelector('.user-menu');
    if (!menu) return;
    if (e.target.closest('.avatar')) {
        menu.classList.toggle('open');
    } else if (!e.target.closest('.user-dropdown')) {
        menu.classList.remove('open');
    }
});

// Асинхронные лайки/дизлайки
document.addEventListener('click', async (e) => {
    const btn = e.target.closest('[data-like]');
    if (!btn) return;
    e.preventDefault();
    const videoId = btn.dataset.videoId;
    const isLike = btn.dataset.like;
    try {
        const res = await fetch(`api_like.php`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: `video_id=${encodeURIComponent(videoId)}&like=${isLike}`
        });
        if (!res.ok) throw new Error('fail');
        const data = await res.json();
        const counter = document.querySelector('[data-likes-count]');
        const dcounter = document.querySelector('[data-dislikes-count]');
        if (counter) counter.textContent = data.likes;
        if (dcounter) dcounter.textContent = data.dislikes;
    } catch (err) {
        console.error(err);
    }
});

// Плавное появление карточек (IntersectionObserver)
if ('IntersectionObserver' in window) {
    const io = new IntersectionObserver((entries) => {
        entries.forEach((entry) => {
            if (entry.isIntersecting) {
                entry.target.classList.add('fade-in');
                io.unobserve(entry.target);
            }
        });
    }, { threshold: 0.1 });
    document.querySelectorAll('.video-card').forEach((el) => io.observe(el));
}

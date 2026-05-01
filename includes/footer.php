</div> <!-- Tutup container main-content -->

<footer class="mt-5 border-top" style="border-color: var(--glass-border) !important; background: var(--theme-bg); color: var(--theme-text);">
    <div class="container py-4 text-center">
        <p class="mb-0 text-secondary"><i class="fa fa-ticket-alt me-2 text-primary"></i> &copy; <?= date('Y') ?> YesPlis</p>
    </div>
</footer>

<!-- Theme Toggle Button -->
<button id="theme-toggle" class="theme-toggle-btn" title="Toggle Light/Dark Mode">
    <i class="fa fa-moon" id="theme-icon"></i>
</button>

<!-- Bootstrap JS Bundle -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
    document.addEventListener("DOMContentLoaded", () => {
        const themeBtn = document.getElementById('theme-toggle');
        const themeIcon = document.getElementById('theme-icon');
        const htmlObj = document.documentElement;
        
        // Cek LocalStorage, default: dark
        const savedTheme = localStorage.getItem('yesplis_theme') || 'light';
        htmlObj.setAttribute('data-bs-theme', savedTheme);
        themeIcon.className = savedTheme === 'dark' ? 'fa fa-sun fa-lg' : 'fa fa-moon fa-lg';
        
        // Toggle theme and save to localStorage
        themeBtn.addEventListener('click', () => {
            const currentTheme = htmlObj.getAttribute('data-bs-theme');
            const newTheme = currentTheme === 'dark' ? 'light' : 'dark';
            htmlObj.setAttribute('data-bs-theme', newTheme);
            localStorage.setItem('yesplis_theme', newTheme);
            themeIcon.className = newTheme === 'dark' ? 'fa fa-sun fa-lg' : 'fa fa-moon fa-lg';
        });

        // Set theme immediately to avoid flash (this should ideally be in header, but for simplicity here)
    });
</script>
</body>
</html>


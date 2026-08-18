    </main>

    <!-- Floating WhatsApp Direct Link Button -->
    <a href="https://wa.me/237690000000?text=Bonjour%20Suivi%20Civil%20BUNEC%20Cameroun" target="_blank" class="chatbot-floating-btn animate-pulse" style="position: fixed; bottom: 30px; right: 30px; background: linear-gradient(135deg, #25D366, #128C7E); color: white; width: 60px; height: 60px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 30px; box-shadow: 0 8px 25px rgba(37, 211, 102, 0.5); z-index: 999; text-decoration: none;" title="Ouvrir le Chatbot WhatsApp Direct">
        <i class="fa-brands fa-whatsapp"></i>
    </a>

    <!-- Floating Telegram Direct Link Button -->
    <a href="https://t.me/Suivicivilcmbot?start=suivi" target="_blank" class="telegram-floating-btn" style="position: fixed; bottom: 100px; right: 30px; background: linear-gradient(135deg, #0088cc, #006699); color: white; width: 52px; height: 52px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 24px; box-shadow: 0 8px 20px rgba(0, 136, 204, 0.4); z-index: 999; text-decoration: none;" title="Ouvrir le Bot Telegram Direct (@Suivicivilcmbot)">
        <i class="fa-brands fa-telegram"></i>
    </a>

    <!-- Footer Officiel Bilingue avec Logo BUNEC sans MINAT ni CM -->
    <footer class="footer mt-auto py-5 bg-dark text-light border-top border-secondary">
        <div class="container">
            <div class="row g-4 mb-4">
                <div class="col-lg-4">
                    <div class="d-flex align-items-center gap-3 mb-3">
                        <img src="images/bunec_logo.png" alt="Logo BUNEC Officiel" class="bg-white p-2 rounded-circle" style="width: 60px; height: 60px; object-fit: contain;">
                        <div>
                            <h4 class="text-white fw-bold mb-0 brand-font">BUNEC Cameroun 🇨🇲</h4>
                            <small class="text-success fw-semibold">National Civil Status Registration Office</small>
                        </div>
                    </div>
                    <p class="text-secondary small"><?php echo __t('footer_tagline'); ?></p>
                </div>
                <div class="col-lg-2 col-6">
                    <h6 class="text-white fw-semibold mb-3">Navigation</h6>
                    <ul class="list-unstyled small">
                        <li class="mb-2"><a href="index.php" class="text-decoration-none text-light opacity-75"><?php echo __t('nav_home'); ?></a></li>
                        <li class="mb-2"><a href="suivi.php" class="text-decoration-none text-light opacity-75"><?php echo __t('nav_suivi'); ?></a></li>
                        <li class="mb-2"><a href="reclamation.php" class="text-decoration-none text-warning"><?php echo __t('nav_reclamation'); ?></a></li>
                    </ul>
                </div>
                <div class="col-lg-3 col-6">
                    <h6 class="text-white fw-semibold mb-3">Services d'État Civil</h6>
                    <ul class="list-unstyled opacity-75 text-light small">
                        <li class="mb-2">Acte de Naissance / Birth Certificate</li>
                        <li class="mb-2">Acte de Mariage / Marriage Certificate</li>
                        <li class="mb-2">Acte de Décès / Death Certificate</li>
                        <li class="mb-2">Alerte SMS, WhatsApp, Telegram</li>
                    </ul>
                </div>
                <div class="col-lg-3">
                    <h6 class="text-white fw-semibold mb-3">Assistance BUNEC</h6>
                    <p class="mb-1 small"><i class="fa-solid fa-phone text-success me-2"></i> +237 222 23 45 67</p>
                    <p class="mb-1 small"><i class="fa-solid fa-envelope text-primary me-2"></i> contact@bunec.cm</p>
                    <p class="mb-0 small"><i class="fa-solid fa-clock text-warning me-2"></i> Lun - Ven: 07h30 - 15h30</p>
                </div>
            </div>
            <hr class="border-secondary">
            <div class="d-flex flex-column flex-md-row justify-content-between align-items-center small text-light opacity-75 py-2">
                <p class="mb-0">© 2026 Suivi Civil - Bureau National de l'État Civil (BUNEC). République du Cameroun - Paix - Travail - Patrie.</p>
                <div class="d-flex gap-3">
                    <span><i class="fa-solid fa-language text-info me-1"></i> Bilingue Français / English</span>
                    <span><i class="fa-solid fa-shield-halved text-success me-1"></i> Code OTP</span>
                </div>
            </div>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

    <!-- Dark Mode Toggle Script -->
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const htmlTag = document.documentElement;
            const themeToggleDesktop = document.getElementById('themeToggleDesktop');
            const themeToggleMobile = document.getElementById('themeToggleMobile');
            const themeIcon = document.getElementById('themeIcon');

            const savedTheme = localStorage.getItem('bunec_theme') || 'light';
            setTheme(savedTheme);

            function setTheme(theme) {
                htmlTag.setAttribute('data-bs-theme', theme);
                localStorage.setItem('bunec_theme', theme);

                if (themeIcon) {
                    themeIcon.className = theme === 'dark' ? 'fa-solid fa-sun text-warning' : 'fa-solid fa-moon text-dark';
                }
            }

            function toggleTheme() {
                const currentTheme = htmlTag.getAttribute('data-bs-theme') || 'light';
                const newTheme = currentTheme === 'light' ? 'dark' : 'light';
                setTheme(newTheme);
            }

            if (themeToggleDesktop) themeToggleDesktop.addEventListener('click', toggleTheme);
            if (themeToggleMobile) themeToggleMobile.addEventListener('click', toggleTheme);
        });
    </script>
</body>
</html>

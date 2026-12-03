</main>
    <footer class="bg-black text-light py-4 border-top border-secondary mt-auto">
        <div class="container d-flex flex-column flex-md-row justify-content-between align-items-center gap-3">
            <div class="d-flex align-items-center gap-2">
                <img src="<?= url ?>public/svg/Logo-blanco-SVG.svg" alt="Star Bites Logo" class="logo-footer">
            </div>
            
            <small class="texto-footer">
                &copy; <?= date('Y') ?> Star Bites. Todos los derechos reservados.
            </small>

            <div class="d-flex gap-3">
                <a href="#" class="text-muted text-decoration-none">Aviso Legal</a>
                <a href="#" class="text-muted text-decoration-none">Privacidad</a>
            </div>
        </div>
    </footer>
    <script>
        // Desplegable del usuario: hover en escritorio y clic en táctil.
        document.addEventListener('DOMContentLoaded', function () {
            document.querySelectorAll('.menu-usuario').forEach(function (menu) {
                const boton = menu.querySelector('.menu-usuario__boton');
                if (!boton) return;

                boton.addEventListener('click', function (evento) {
                    evento.stopPropagation();
                    const abierto = menu.classList.toggle('menu-usuario--abierto');
                    boton.setAttribute('aria-expanded', abierto ? 'true' : 'false');
                });
            });

            document.addEventListener('click', function () {
                document.querySelectorAll('.menu-usuario--abierto').forEach(function (menu) {
                    menu.classList.remove('menu-usuario--abierto');
                    const boton = menu.querySelector('.menu-usuario__boton');
                    if (boton) boton.setAttribute('aria-expanded', 'false');
                });
            });
        });
    </script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

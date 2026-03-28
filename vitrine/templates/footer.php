    </main>

    <!-- Back to Top -->
    <div class="text-center py-3" style="background: var(--navbar-secondary);">
        <a href="#" class="text-white text-decoration-none small" onclick="window.scrollTo({top:0,behavior:'smooth'});return false;">
            Voltar ao topo
        </a>
    </div>

    <!-- Footer -->
    <footer style="background: var(--navbar-secondary); color: #DDD; border-top: 1px solid #3A4553;">
        <div class="container-lg py-5">
            <div class="row g-4">
                <div class="col-md-3">
                    <h6 class="text-white fw-bold mb-3">
                        <i class="bi bi-shop" style="color: var(--accent-color);"></i> Vitrine Online
                    </h6>
                    <p class="small mb-0" style="color: #999;">
                        Marketplace de lojas virtuais. Conectando vendedores e compradores em um lugar seguro.
                    </p>
                </div>
                <div class="col-md-3">
                    <h6 class="text-white fw-bold mb-3">Conheça-nos</h6>
                    <ul class="list-unstyled small" style="color: #999;">
                        <li class="mb-1"><a href="<?php echo SITE_URL; ?>/produtos" class="text-decoration-none" style="color: #CCC;">Todos os Produtos</a></li>
                        <li class="mb-1"><a href="<?php echo SITE_URL; ?>/produtos?destaque=1" class="text-decoration-none" style="color: #CCC;">Destaques</a></li>
                    </ul>
                </div>
                <div class="col-md-3">
                    <h6 class="text-white fw-bold mb-3">Sua Conta</h6>
                    <ul class="list-unstyled small" style="color: #999;">
                        <li class="mb-1"><a href="<?php echo SITE_URL; ?>/login" class="text-decoration-none" style="color: #CCC;">Login</a></li>
                        <li class="mb-1"><a href="<?php echo SITE_URL; ?>/registro" class="text-decoration-none" style="color: #CCC;">Criar Conta</a></li>
                        <li class="mb-1"><a href="<?php echo SITE_URL; ?>/carrinho" class="text-decoration-none" style="color: #CCC;">Carrinho</a></li>
                    </ul>
                </div>
                <div class="col-md-3">
                    <h6 class="text-white fw-bold mb-3">Contato</h6>
                    <p class="small mb-1" style="color: #999;">
                        <i class="bi bi-envelope me-1"></i> contato@vitrineonline.com
                    </p>
                    <p class="small mb-0" style="color: #999;">
                        <i class="bi bi-telephone me-1"></i> (11) 3000-0000
                    </p>
                </div>
            </div>
        </div>
        <div style="background: var(--navbar-bg); padding: 1rem 0;">
            <div class="container-lg text-center">
                <p class="mb-0 small" style="color: #666;">
                    &copy; <?php echo date('Y'); ?> Vitrine Online. Todos os direitos reservados.
                </p>
            </div>
        </div>
    </footer>

    <!-- Bootstrap 5.3.3 JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

    <!-- CEP Auto-fill Script -->
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const cepInput = document.getElementById('cep');
            if (cepInput) {
                cepInput.addEventListener('blur', function() {
                    const cep = this.value.replace(/\D/g, '');
                    if (cep.length === 8) {
                        fetch('<?php echo SITE_URL; ?>/api/cep?cep=' + cep)
                            .then(response => response.json())
                            .then(data => {
                                if (!data.erro) {
                                    const enderecoInput = document.getElementById('endereco');
                                    const bairroInput = document.getElementById('bairro');
                                    const cidadeInput = document.getElementById('cidade');
                                    const estadoInput = document.getElementById('estado');

                                    if (enderecoInput) enderecoInput.value = data.logradouro || '';
                                    if (bairroInput) bairroInput.value = data.bairro || '';
                                    if (cidadeInput) cidadeInput.value = data.localidade || '';
                                    if (estadoInput) estadoInput.value = data.uf || '';
                                }
                            });
                    }
                });
            }

            // Auto-dismiss alerts after 5 seconds
            const alerts = document.querySelectorAll('.alert');
            alerts.forEach(alert => {
                setTimeout(() => {
                    const bsAlert = new bootstrap.Alert(alert);
                    bsAlert.close();
                }, 5000);
            });
        });
    </script>

    <?php if (!empty($extraJs)): echo $extraJs; endif; ?>
</body>
</html>

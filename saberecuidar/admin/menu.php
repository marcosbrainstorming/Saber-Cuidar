<?php
// admin/menu.php - Menu de Navegação Administrativo (Saber & Cuidar)
$pagina_atual = basename($_SERVER['PHP_SELF']);

// Define o nome de exibição do usuário de forma segura
$nome_exibicao = "Administrador";
if (isset($_SESSION['usuario_nome'])) {
    // Pega o primeiro nome para não esticar o menu
    $partes_nome = explode(' ', trim($_SESSION['usuario_nome']));
    $nome_exibicao = $partes_nome[0];
}
?>
<nav class="navbar navbar-expand-lg navbar-dark mb-4 shadow-sm" style="background-color: #1e293b; border-bottom: 3px solid #e2e8f0;">
    <div class="container">
        <!-- Logo / Identidade Visual -->
        <a class="navbar-brand fw-bold d-flex align-items-center" href="dashboard.php" style="letter-spacing: 0.5px;">
            <i class="bi bi-scissors text-warning me-2" style="font-size: 1.2rem;"></i>
            <span class="text-warning">saber</span><span class="text-white">&</span><span class="text-light">cuidar</span>
        </a>
        
        <!-- Botão Mobile -->
        <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse" data-bs-target="#navAdmin" aria-controls="navAdmin" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>
        
        <!-- Links de Navegação -->
        <div class="collapse navbar-collapse" id="navAdmin">
            <ul class="navbar-nav me-auto mb-2 mb-lg-0 gap-1">
                <li class="nav-item">
                    <a class="nav-link px-3 py-2 rounded <?= $pagina_atual == 'dashboard.php' ? 'active text-warning fw-semibold' : 'text-white-50' ?>" 
                       href="dashboard.php" style="<?= $pagina_atual == 'dashboard.php' ? 'background: rgba(255,193,7,0.1);' : '' ?>">
                        <i class="bi bi-grid-1x2-fill me-1"></i> Painel / Aprovações
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link px-3 py-2 rounded <?= $pagina_atual == 'solicitar.php' ? 'active text-warning fw-semibold' : 'text-white-50' ?>" 
                       href="solicitar.php" style="<?= $pagina_atual == 'solicitar.php' ? 'background: rgba(255,193,7,0.1);' : '' ?>">
                        <i class="bi bi-calendar-plus me-1"></i> Novo Agendamento
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link px-3 py-2 rounded <?= $pagina_atual == 'alunos.php' ? 'active text-warning fw-semibold' : 'text-white-50' ?>" 
                       href="alunos.php" style="<?= $pagina_atual == 'alunos.php' ? 'background: rgba(255,193,7,0.1);' : '' ?>">
                        <i class="bi bi-people-fill me-1"></i> Alunos
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link px-3 py-2 rounded <?= $pagina_atual == 'servicos.php' ? 'active text-warning fw-semibold' : 'text-white-50' ?>" 
                       href="servicos.php" style="<?= $pagina_atual == 'servicos.php' ? 'background: rgba(255,193,7,0.1);' : '' ?>">
                        <i class="bi bi-journal-check me-1"></i> Serviços
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link px-3 py-2 rounded <?= $pagina_atual == 'relatorios.php' ? 'active text-warning fw-semibold' : 'text-white-50' ?>" 
                       href="relatorios.php" style="<?= $pagina_atual == 'relatorios.php' ? 'background: rgba(255,193,7,0.1);' : '' ?>">
                        <i class="bi bi-bar-chart-line-fill me-1"></i> Relatórios
                    </a>
                </li>
            </ul>
            
            <!-- Controle do Usuário / Sair -->
            <div class="navbar-nav align-items-center gap-3">
                <div class="d-none d-lg-flex align-items-center text-white-50 small">
                    <i class="bi bi-person-circle text-warning me-2" style="font-size: 1.1rem;"></i>
                    <span>Professora <strong class="text-white"><?= htmlspecialchars($nome_exibicao); ?></strong></span>
                </div>
                <hr class="d-lg-none text-white-50 w-100 my-2">
                <a class="btn btn-sm btn-outline-danger px-3 py-1 text-white border-danger-subtle w-100 w-lg-auto" 
                   href="../logout.php" 
                   style="border-radius: 6px; font-weight: 500;"
                   onclick="return confirm('Deseja realmente sair do painel administrativo?');">
                    <i class="bi bi-box-arrow-right me-1"></i> Sair
                </a>
            </div>
        </div>
    </div>
</nav>
<?php
// =====================================================
// Configurações básicas do projeto
// =====================================================
date_default_timezone_set('America/Sao_Paulo');

define('BASE_URL', '/fatec_eventos');

define('DB_HOST', 'localhost');
define('DB_NAME', 'fatec_eventos');
define('DB_USER', 'root');
define('DB_PASS', '');

// -----------------------------------------------------
// PAGAMENTOS
// -----------------------------------------------------
// 'simulado' -> o pagamento é aprovado na hora (use só para testes/demonstração).
// 'manual'   -> o aluno paga por Pix e o administrador confirma o pagamento
//               em Painel > Inscrições.
define('PAGAMENTO_MODO', 'simulado');

// Dados do Pix (usados para gerar o "copia e cola" com o valor da inscrição).
// Chave pode ser CPF/CNPJ, e-mail, telefone (+55...) ou chave aleatória.
define('PIX_CHAVE', '');
define('PIX_NOME', 'FATEC OURINHOS');   // até 25 caracteres, sem acento
define('PIX_CIDADE', 'OURINHOS');       // até 15 caracteres, sem acento

// Por quantos minutos uma inscrição ainda não paga reserva as vagas.
define('RESERVA_MINUTOS', 60);

// -----------------------------------------------------
// CERTIFICADO
// -----------------------------------------------------
// O certificado só é liberado para inscrição PAGA com PRESENÇA CONFIRMADA
// pela organização (Painel > Presença: lista de presença ou check-in por código).

// -----------------------------------------------------
// E-MAIL (usado no "Esqueci minha senha")
// -----------------------------------------------------
// 'tela'    -> TESTE: mostra o link de redefinição na própria tela, sem enviar e-mail.
//              NÃO use no site publicado (qualquer pessoa veria o link de outra conta).
// 'arquivo' -> grava a mensagem em storage/emails.log (bom para testar sem servidor de e-mail).
// 'mail'    -> envia de verdade pela função mail() do PHP (exige servidor de e-mail configurado).
define('EMAIL_MODO', 'tela');
define('EMAIL_REMETENTE', 'nao-responda@fatecourinhos.local');
define('EMAIL_REMETENTE_NOME', 'Fatec Eventos Ourinhos');

// Endereço completo do site, usado nos links enviados por e-mail.
// Ex.: 'https://eventos.suafatec.edu.br/fatec_eventos'. Vazio = detecta automaticamente
// (em produção, preencha: é mais seguro).
define('SITE_URL', '');

// Por quantos minutos o link de redefinição de senha vale.
define('RESET_SENHA_MINUTOS', 60);

session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
session_start();

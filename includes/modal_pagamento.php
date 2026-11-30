<?php
/**
 * Janela (modal) de inscrição/pagamento, usada em evento.php e minhas_inscricoes.php.
 * $modalCheckout = true  -> inclui a etapa "Resumo" (antes do pagamento).
 */
$modalCheckout = !empty($modalCheckout);
$simulado = PAGAMENTO_MODO === 'simulado';
?>
<div class="modal" id="payModal" hidden
     data-modo="<?= $simulado ? 'simulado' : 'manual' ?>"
     data-csrf="<?= h(csrf_token()) ?>"
     data-base="<?= h(BASE_URL) ?>"
     data-pix-ok="<?= PIX_CHAVE !== '' ? '1' : '0' ?>">
    <div class="modal-backdrop" data-close></div>
    <div class="modal-box" role="dialog" aria-modal="true" aria-labelledby="modalTitle">
        <button type="button" class="modal-x" data-close aria-label="Fechar">×</button>
        <h2 id="modalTitle">Inscrição</h2>
        <div class="modal-alert alert error" id="modalErro" hidden></div>

        <?php if ($modalCheckout): ?>
        <div class="modal-step" data-step="resumo">
            <p class="modal-sub"><b><?= h($resumoTitulo ?? '') ?></b><br>Atividades que você escolheu:</p>
            <ul class="resumo-lista" id="resumoLista"></ul>
            <div class="resumo-total"><span>Total</span><strong><?= ($resumoValor ?? 0) > 0 ? money($resumoValor) : 'Gratuito' ?></strong></div>
            <button type="button" class="primary-btn block" id="btnConfirmar"><?= ($resumoValor ?? 0) > 0 ? 'Ir para o pagamento →' : 'Confirmar inscrição →' ?></button>
        </div>
        <?php endif; ?>

        <div class="modal-step" data-step="pagamento" hidden>
            <div class="pay-head">
                <div><small>Inscrição</small><strong id="payCodigo">—</strong></div>
                <div class="right"><small>Valor a pagar</small><strong id="payTotal">R$ 0,00</strong></div>
            </div>

            <div class="pay-tabs" role="tablist">
                <button type="button" class="pay-tab active" data-metodo="pix" role="tab">Pix</button>
                <?php if ($simulado): ?><button type="button" class="pay-tab" data-metodo="cartao" role="tab">Cartão</button><?php endif; ?>
            </div>

            <div class="pay-panel" data-panel="pix">
                <div id="pixReal" hidden>
                    <div class="pix-qr" id="pixQr"></div>
                    <p class="pix-help">Abra o app do seu banco, escolha <b>Pix → Copia e Cola</b> (ou leia o QR Code) e pague o valor exato.</p>
                    <textarea id="pixCodigo" readonly rows="3"></textarea>
                    <button type="button" class="outline-btn block" id="btnCopiar">Copiar código Pix</button>
                </div>
                <div id="pixDemo" hidden>
                    <p class="pix-help">A chave Pix da instituição ainda não foi configurada (<code>PIX_CHAVE</code> em <code>config/config.php</code>). Em modo de demonstração você pode simular o pagamento abaixo.</p>
                </div>
                <button type="button" class="primary-btn block" id="btnPagarPix"><?= $simulado ? 'Simular pagamento Pix' : 'Já fiz o pagamento' ?></button>
                <?php if (!$simulado): ?><p class="pix-help small">Depois que você informar o pagamento, o organizador confirma o recebimento e libera sua inscrição. O certificado vem depois, com a confirmação da sua presença no evento.</p><?php endif; ?>
            </div>

            <?php if ($simulado): ?>
            <div class="pay-panel" data-panel="cartao" hidden>
                <p class="pix-help"><b>Modo demonstração:</b> nenhum dado de cartão é enviado ou guardado. Para cobrar cartões de verdade é preciso integrar um gateway de pagamento.</p>
                <label>Nome no cartão<input id="cNome" autocomplete="off" placeholder="Como está no cartão"></label>
                <label>Número do cartão<input id="cNum" inputmode="numeric" autocomplete="off" placeholder="0000 0000 0000 0000" maxlength="19"></label>
                <div class="form-grid">
                    <label>Validade<input id="cVal" autocomplete="off" placeholder="MM/AA" maxlength="5"></label>
                    <label>CVV<input id="cCvv" inputmode="numeric" autocomplete="off" placeholder="000" maxlength="4"></label>
                </div>
                <button type="button" class="primary-btn block" id="btnPagarCartao">Pagar com cartão</button>
            </div>
            <?php endif; ?>
        </div>

        <div class="modal-step" data-step="ok" hidden>
            <div class="ok-icon" id="okIcon">✓</div>
            <h3 id="okTitulo">Tudo certo!</h3>
            <p id="okTexto"></p>
            <div class="ok-actions">
                <a class="primary-btn" id="okLink1" href="<?= BASE_URL ?>/minhas_inscricoes.php">Minhas inscrições</a>
                <a class="outline-btn" id="okLink2" href="<?= BASE_URL ?>/certificados.php" hidden>Meus certificados</a>
            </div>
        </div>
    </div>
</div>
<script src="<?= BASE_URL ?>/assets/js/qrcode.js"></script>

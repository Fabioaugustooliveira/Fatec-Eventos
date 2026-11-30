document.addEventListener('DOMContentLoaded', () => {
    const $ = (s, r = document) => r.querySelector(s);
    const $$ = (s, r = document) => Array.from(r.querySelectorAll(s));
    const brl = v => v.toLocaleString('pt-BR', { style: 'currency', currency: 'BRL' });

    // ---------- Pesquisa ----------
    const searchBtn = document.getElementById('searchBtn');
    const panel = document.getElementById('searchPanel');
    if (searchBtn && panel) {
        searchBtn.addEventListener('click', () => {
            panel.classList.toggle('open');
            if (panel.classList.contains('open')) panel.querySelector('input')?.focus();
        });
    }

    // ---------- Menu no celular ----------
    const navToggle = document.getElementById('navToggle');
    const nav = document.getElementById('mainNav');
    if (navToggle && nav) {
        navToggle.addEventListener('click', () => {
            const aberto = nav.classList.toggle('open');
            navToggle.setAttribute('aria-expanded', aberto ? 'true' : 'false');
        });
    }

    // ---------- Confirmações ----------
    document.querySelectorAll('[data-confirm]').forEach(el => {
        el.addEventListener('click', (event) => {
            if (!confirm(el.dataset.confirm)) event.preventDefault();
        });
    });

    // ---------- Animação de entrada ----------
    const reveal = () => {
        document.querySelectorAll('.event-card, .about-card, .form-card').forEach(el => {
            const top = el.getBoundingClientRect().top;
            if (top < window.innerHeight - 40) el.classList.add('visible');
        });
    };
    window.addEventListener('scroll', reveal);
    reveal();

    // =====================================================
    // Janela de inscrição / pagamento
    // =====================================================
    const modal = document.getElementById('payModal');
    let precisaRecarregar = false;
    let inscricaoAtual = null;   // {id, codigo, total, pix}
    let metodo = 'pix';

    const erroBox = $('#modalErro');
    const showErro = msg => { if (!erroBox) return; erroBox.textContent = msg || ''; erroBox.hidden = !msg; };
    const step = nome => {
        $$('.modal-step', modal).forEach(s => { s.hidden = s.dataset.step !== nome; });
        showErro('');
    };
    const post = async (url, dados) => {
        const fd = new FormData();
        Object.entries(dados).forEach(([k, v]) => fd.append(k, v));
        fd.append('csrf', modal.dataset.csrf);
        let r;
        try {
            r = await fetch(modal.dataset.base + '/' + url, { method: 'POST', body: fd, credentials: 'same-origin', headers: { 'X-CSRF-Token': modal.dataset.csrf } });
        } catch (e) {
            return { ok: false, erro: 'Sem conexão com o servidor. Tente novamente.' };
        }
        try { return await r.json(); } catch (e) { return { ok: false, erro: 'Resposta inesperada do servidor.' }; }
    };
    const withBusy = async (btn, fn) => {
        const txt = btn.textContent; btn.disabled = true; btn.textContent = 'Aguarde...';
        try { await fn(); } finally { btn.disabled = false; btn.textContent = txt; }
    };

    function abrirModal(titulo) {
        $('#modalTitle').textContent = titulo;
        modal.hidden = false;
        document.body.classList.add('modal-open');
    }
    function fecharModal() {
        modal.hidden = true;
        document.body.classList.remove('modal-open');
        if (precisaRecarregar) location.reload();
    }

    function escolherMetodo(m) {
        metodo = m;
        $$('.pay-tab', modal).forEach(t => t.classList.toggle('active', t.dataset.metodo === m));
        $$('.pay-panel', modal).forEach(p => { p.hidden = p.dataset.panel !== m; });
        showErro('');
    }

    function abrirPagamento(insc) {
        inscricaoAtual = insc;
        $('#payCodigo').textContent = insc.codigo;
        $('#payTotal').textContent = brl(Number(insc.total));
        const pixReal = $('#pixReal'), pixDemo = $('#pixDemo');
        const temPix = !!insc.pix;
        pixReal.hidden = !temPix;
        pixDemo.hidden = temPix;
        if (temPix) {
            $('#pixCodigo').value = insc.pix;
            const qr = $('#pixQr');
            qr.innerHTML = '';
            try { window.FatecQR(qr, insc.pix, 200); } catch (e) { /* sem QR: o copia e cola continua valendo */ }
        }
        escolherMetodo('pix');
        abrirModal('Pagamento');
        step('pagamento');
    }

    function concluido(status) {
        precisaRecarregar = true;
        const ok = status === 'pago';
        $('#okIcon').textContent = ok ? '✓' : '⏳';
        $('#okIcon').classList.toggle('wait', !ok);
        $('#okTitulo').textContent = ok ? 'Inscrição confirmada!' : 'Pagamento informado';
        $('#okTexto').textContent = ok
            ? 'Inscrição confirmada. Seu certificado será liberado na aba Certificados depois que a organização confirmar a sua presença no evento.'
            : 'Assim que o organizador confirmar o recebimento, sua inscrição será liberada. O certificado fica disponível depois da confirmação da sua presença no evento.';
        $('#okLink2').hidden = !ok;
        $('#modalTitle').textContent = ok ? 'Tudo certo!' : 'Quase lá';
        step('ok');
    }

    if (modal) {
        modal.addEventListener('click', e => { if (e.target.closest('[data-close]')) fecharModal(); });
        document.addEventListener('keydown', e => { if (e.key === 'Escape' && !modal.hidden) fecharModal(); });
        $$('.pay-tab', modal).forEach(t => t.addEventListener('click', () => escolherMetodo(t.dataset.metodo)));

        $('#btnCopiar')?.addEventListener('click', async (e) => {
            const campo = $('#pixCodigo');
            try { await navigator.clipboard.writeText(campo.value); } catch (err) { campo.select(); document.execCommand('copy'); }
            e.target.textContent = 'Código copiado ✓';
            setTimeout(() => { e.target.textContent = 'Copiar código Pix'; }, 2000);
        });

        const pagar = async (btn) => withBusy(btn, async () => {
            const r = await post('pagar.php', { inscricao_id: inscricaoAtual.id, metodo });
            if (r.ok) concluido(r.status);
            else if (r.login) location.href = modal.dataset.base + '/login.php';
            else showErro(r.erro || 'Não foi possível registrar o pagamento.');
        });
        $('#btnPagarPix')?.addEventListener('click', e => pagar(e.currentTarget));
        $('#btnPagarCartao')?.addEventListener('click', e => {
            const num = $('#cNum').value.replace(/\D/g, ''), val = $('#cVal').value, cvv = $('#cCvv').value.replace(/\D/g, '');
            if (!$('#cNome').value.trim() || num.length < 13 || !/^\d{2}\/\d{2}$/.test(val) || cvv.length < 3) {
                showErro('Preencha os dados do cartão (demonstração).');
                return;
            }
            pagar(e.currentTarget);
        });
        $('#cNum')?.addEventListener('input', e => { e.target.value = e.target.value.replace(/\D/g, '').slice(0, 16).replace(/(\d{4})(?=\d)/g, '$1 '); });
        $('#cVal')?.addEventListener('input', e => { let v = e.target.value.replace(/\D/g, '').slice(0, 4); if (v.length > 2) v = v.slice(0, 2) + '/' + v.slice(2); e.target.value = v; });

        // Minhas inscrições: botão "Pagar agora"
        $$('.js-pagar').forEach(b => b.addEventListener('click', () => {
            abrirPagamento({ id: b.dataset.id, codigo: b.dataset.codigo, total: b.dataset.total, pix: b.dataset.pix });
        }));
    }

    // =====================================================
    // Página do evento: escolher atividades e se inscrever
    // =====================================================
    const page = $('.ev-page[data-evento]');
    if (page && modal) {
        const chave = 'fatec_sel_' + page.dataset.evento;
        const linhas = $$('.act-row', page);
        const temAtividades = page.dataset.temAtividades === '1';
        const preco = Number(page.dataset.preco || 0);
        const bar = $('#checkoutBar');
        const aviso = $('#selAviso');
        const sel = new Set();

        const gravar = () => { try { sessionStorage.setItem(chave, JSON.stringify([...sel])); } catch (e) {} };
        function atualiza() {
            linhas.forEach(r => {
                const on = sel.has(r.dataset.id), t = $('.act-toggle', r);
                if (!t) return;
                r.classList.toggle('selecionada', on);
                t.setAttribute('aria-pressed', on ? 'true' : 'false');
                t.textContent = on ? 'Selecionada ✓' : 'Selecionar';
            });
            if (bar) {
                bar.hidden = sel.size === 0;
                $('#barQtd').textContent = sel.size;
                $('#barTotal').textContent = '· Total ' + (preco > 0 ? brl(preco) : 'Gratuito');
            }
            if (aviso && sel.size > 0) aviso.classList.remove('on');
            gravar();
        }
        linhas.forEach(r => $('.act-toggle', r)?.addEventListener('click', () => {
            sel.has(r.dataset.id) ? sel.delete(r.dataset.id) : sel.add(r.dataset.id);
            atualiza();
        }));

        // Restaura a escolha (ex.: depois do login)
        try {
            JSON.parse(sessionStorage.getItem(chave) || '[]').forEach(id => {
                if ($('.act-row[data-id="' + id + '"] .act-toggle', page)) sel.add(String(id));
            });
        } catch (e) {}
        atualiza();

        const abrirResumo = () => {
            if (temAtividades && sel.size === 0) {
                aviso?.classList.add('on');
                $('#atividades')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
                return;
            }
            if (page.dataset.logado !== '1') { gravar(); location.href = page.dataset.login; return; }
            const ul = $('#resumoLista');
            ul.innerHTML = '';
            linhas.filter(r => sel.has(r.dataset.id)).forEach(r => {
                const li = document.createElement('li');
                const a = document.createElement('span'), b = document.createElement('span');
                a.textContent = r.dataset.titulo; b.textContent = r.dataset.quando || '';
                li.append(a, b); ul.appendChild(li);
            });
            ul.hidden = sel.size === 0;
            abrirModal('Resumo da inscrição');
            step('resumo');
        };
        $('#btnCheckout')?.addEventListener('click', abrirResumo);
        $('#btnCheckoutBar')?.addEventListener('click', abrirResumo);

        $('#btnConfirmar')?.addEventListener('click', e => withBusy(e.currentTarget, async () => {
            const dados = { evento_id: page.dataset.evento };
            [...sel].forEach((id, i) => { dados['atividades[' + i + ']'] = id; });
            const r = await post('inscrever.php', dados);
            if (r.ok) {
                try { sessionStorage.removeItem(chave); } catch (err) {}
                precisaRecarregar = true;
                if (r.inscricao.status === 'pago') concluido('pago');
                else abrirPagamento(r.inscricao);
            } else if (r.login) {
                gravar(); location.href = page.dataset.login;
            } else {
                showErro(r.erro || 'Não foi possível concluir a inscrição.');
            }
        }));
    }
});

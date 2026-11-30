# Site de Eventos - Fatec Ourinhos (PHP + MySQL)

## Como funciona
- **Evento = curso.** O valor e as vagas são do curso inteiro. Quem se inscreve paga uma vez só.
- **Atividades** têm título, descrição, **data, horário e vagas próprias**. Não têm preço. Na inscrição o participante **escolhe quais atividades vai fazer** (pelo menos uma); o certificado e "Minhas inscrições" mostram só as escolhidas.
- Duas atividades no mesmo dia e horário não podem ser escolhidas juntas. Atividade lotada fica "Esgotada", mesmo que o evento ainda tenha vagas.
- A página do evento mostra **valor, prazo e quantas vagas ainda restam** (ou "Esgotado").
- **Certificado:** liberado só para inscrição **paga** (ou gratuita) com **presença confirmada** pela organização (veja "Presença e certificados" abaixo).
- **Esqueci minha senha:** link na tela de login; funciona para alunos, professores, visitantes e administradores (veja "Esqueci minha senha").
- **Login** para aluno, professor, visitante e administrador (mesma tela). Abas **Minhas inscrições** e **Certificados** no topo.
- **Aba Parceiros** pública (parceiros e doadores), gerenciada pelo admin.

## Painel do administrador
- **Eventos e atividades:** cadastro com **organizador** (lista), **local** (lista pré-cadastrada ou "Outro"), valor, vagas, prazo, carga horária e banner (upload).
- **Locais** e **Organizadores:** cadastros editáveis (já vêm: Quadra de esportes, Biblioteca, Sala 1, Sala 2, Auditório, Sala de computadores).
- **Parceiros:** parceiros e doadores com logo, site e descrição.
- **Inscrições e pagamentos:** confirmar/cancelar e exportar CSV. **Usuários.** **Mensagens.**
- **Presença:** lista de presença e check-in por código por evento (libera os certificados).
- **Despesas:** relatório por evento (receita, despesas, saldo, custo por participante) e lançamento das despesas de cada evento.

## Instalação no XAMPP
1. Copie a pasta `fatec_eventos` para `C:\xampp\htdocs\`. Ligue Apache e MySQL.
2. No phpMyAdmin, escolha o caso:
   - **Banco novo/vazio:** importe `database.sql`.
   - **Já está com a V4 (local por atividade):** selecione o banco `fatec_eventos` e importe só **`migracao_v5.sql`** (esqueci a senha, despesas e presença; pode rodar mais de uma vez).
   - **Já está com a V2 (valor por curso, sem escolha de atividades):** importe **`migracao_v3.sql`**, depois `migracao_v4.sql` e `migracao_v5.sql`.
   - **Está com a V1 (atividades com preço):** importe `migracao_v2.sql`, depois `migracao_v3.sql`, `migracao_v4.sql` e `migracao_v5.sql`.
   - **Versão original (sem inscrições):** importe `migracao.sql`, depois `migracao_v2.sql`, `migracao_v3.sql`, `migracao_v4.sql` e `migracao_v5.sql`.
3. Abra `http://localhost/fatec_eventos/`.

Admin: `admin@fatecourinhos.local` / `admin123` (troque a senha!).

### Atenção nas migrações
- **V3:** se suas atividades já tinham um número em "vagas", ele passa a valer como limite da atividade. Revise em Eventos e atividades > Atividades (0 = ilimitadas).
- **V2:**
- O valor do curso passa a ser o **maior valor** que as atividades tinham. **Revise cada evento** no painel.
- As atividades antigas ficam como programação (o preço delas deixa de valer).
- A tabela antiga de itens de inscrição é removida. Inscrições já existentes continuam, com o total que tinham.

## Pagamentos (config/config.php)
- `PAGAMENTO_MODO = 'simulado'` (padrão): aprova tudo na hora, **só para testes**.
- Uso real: `PAGAMENTO_MODO = 'manual'` + `PIX_CHAVE`. O aluno paga o Pix e informa; o admin confirma em **Inscrições e pagamentos**. O certificado só libera depois da confirmação da presença.
- Cartão automático exige gateway (Mercado Pago, Stripe etc.); não incluído.

## Esqueci minha senha
- Link **"Esqueci minha senha"** no login. A pessoa informa o e-mail e recebe um link (vale 60 minutos, uso único) para criar uma nova senha. Vale também para o administrador.
- A resposta da tela é sempre a mesma, exista o e-mail ou não, e cada e-mail pode pedir no máximo 3 links por hora.
- `EMAIL_MODO` em `config/config.php`:
  - `'tela'` (padrão, **só para testes**): o link aparece na própria página, sem enviar e-mail.
  - `'arquivo'`: grava a mensagem em `storage/emails.log`.
  - `'mail'`: envia de verdade com `mail()`. No XAMPP é preciso configurar o sendmail (`php.ini` + `sendmail.ini`) ou usar um servidor de e-mail da hospedagem.
- Ao publicar: troque para `'mail'`, ajuste `EMAIL_REMETENTE` e preencha `SITE_URL` (ex.: `https://seusite.com.br/fatec_eventos`).

## Presença e certificados
- Painel > **Presença** > escolha o evento. Duas formas de confirmar:
  1. **Lista de presença:** marque os participantes e clique em **Salvar lista de presença** (tem busca e "marcar todos os visíveis"). O botão **Imprimir lista** gera a folha com coluna de assinatura para a entrada do evento.
  2. **Check-in por código:** digite (ou use leitor de código de barras) o código da inscrição, ex.: `FT-1A2B3C4D5E`. O participante também vê um **QR Code** em *Minhas inscrições*; ao ler com a câmera do celular de um administrador logado, abre a confirmação de presença.
- Só inscrição **paga** pode ter presença. A confirmação libera na hora o certificado (aba **Certificados** do participante) e a validação por código. Dá para desmarcar a presença na lista.
- Quem está com certificado bloqueado vê o motivo na própria tela ("Presença não confirmada").
- Exportação em CSV da lista (nome, código, status, presença, data/hora, forma).

## Despesas por evento
- Painel > **Despesas**: relatório com um cartão por evento (receita confirmada, despesas, saldo, custo por participante, barra e legenda por categoria, lista dos lançamentos). Filtro por evento e por período, **Imprimir relatório** e **Exportar CSV**.
- **Lançar despesas** de cada evento: categoria (aluguel, alimentação, banners e impressos, convidado/palestrante, brindes, decoração, transporte, serviços, outros), descrição, fornecedor, quantidade, valor unitário e data. O total é quantidade × valor unitário. Valores com vírgula nos centavos (ex.: `1.500,00`).

## Observações
- `assets/uploads` precisa de permissão de escrita (banners e logos enviados pelo painel).
- Eventos com inscrições não podem ser excluídos (para não apagar certificados); use "Ocultar".

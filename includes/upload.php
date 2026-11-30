<?php
/**
 * Salva uma imagem enviada (JPG, PNG, WEBP ou GIF, até 5 MB) em assets/uploads.
 * Retorna o caminho relativo, '' se nada foi enviado, ou lança RuntimeException com a mensagem de erro.
 */
function salvar_imagem(array $arq, string $prefixo = 'img'): string {
    if (($arq['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) return '';
    if ($arq['error'] !== UPLOAD_ERR_OK) throw new RuntimeException('Falha no envio da imagem.');
    if ($arq['size'] > 5 * 1024 * 1024) throw new RuntimeException('A imagem deve ter no máximo 5 MB.');
    $info = @getimagesize($arq['tmp_name']);
    $ext = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_WEBP => 'webp', IMAGETYPE_GIF => 'gif'][$info[2] ?? 0] ?? null;
    if (!$ext) throw new RuntimeException('Envie uma imagem JPG, PNG, WEBP ou GIF.');
    $dir = __DIR__ . '/../assets/uploads';
    if (!is_dir($dir) && !mkdir($dir, 0755, true)) throw new RuntimeException('Não foi possível criar a pasta de uploads.');
    $nome = $prefixo . '_' . bin2hex(random_bytes(8)) . '.' . $ext;
    if (!move_uploaded_file($arq['tmp_name'], "$dir/$nome")) throw new RuntimeException('Não foi possível salvar a imagem.');
    return 'assets/uploads/' . $nome;
}

<?php
// 6. Path Traversal: cada sink do escopo (positivo) e o sanitizer basename (negativo). Ver expected.json.
// realpath + verificação de prefixo e whitelist ficam em tests/Fixtures/realpath-guard e tests/Fixtures/whitelist.
$arquivo = $_GET['arquivo'];
fopen($arquivo, 'r');
file_get_contents($arquivo);
file_put_contents($arquivo, 'conteudo');
readfile($arquivo);
file($arquivo);
unlink($arquivo);
copy($arquivo, '/tmp/copia');
rename($arquivo, '/tmp/novo-nome');
mkdir($arquivo);
rmdir($arquivo);
opendir($arquivo);
scandir($arquivo);
is_file($arquivo);
file_exists($arquivo);
move_uploaded_file($_FILES['foto']['tmp_name'], 'uploads/' . $_FILES['foto']['name']);
highlight_file($arquivo);
show_source($arquivo);

// Negativos: basename; origem do move_uploaded_file (tmp_name é gerado pelo servidor)
readfile('uploads/' . basename($arquivo));
move_uploaded_file($_FILES['foto']['tmp_name'], 'uploads/' . basename($_FILES['foto']['name']));

<?php

declare(strict_types=1);

namespace Tcc;

use Tcc\Enum\Category;
use Tcc\Enum\CryptoSubgroup;

/**
 * Recomendações de correção PRÉ-DEFINIDAS do algoritmo (docs/escopo-vulnerabilidades.md, "Pendências"): um texto
 * fixo por categoria e, na categoria 8 (criptografia insegura), também um texto por subgrupo. Este é o único lugar
 * do núcleo com esses textos. Eles não dependem do achado (não citam arquivo nem variável) e não entram nas métricas.
 */
final class Recommendation
{
    private const BY_CATEGORY = [
        'SQL_INJECTION' => 'Use prepared statements com parâmetros vinculados (mysqli::prepare + bind_param ou '
            . 'PDO::prepare + execute) e nunca concatene dados da requisição na consulta; escapes como '
            . 'mysqli_real_escape_string e addslashes não protegem valores fora de aspas.',
        'XSS' => "Escape toda saída com htmlspecialchars(\$valor, ENT_QUOTES, 'UTF-8') no momento de imprimir; "
            . 'strip_tags e filter_var com FILTER_SANITIZE_* não substituem esse escape.',
        'COMMAND_INJECTION' => 'Evite executar comandos do sistema com dados da requisição; se for inevitável, '
            . 'valide o valor contra uma lista fixa e passe cada argumento por escapeshellarg (escapeshellcmd ainda '
            . 'permite injetar argumentos).',
        'CODE_INJECTION' => 'Não passe dados da requisição para eval, assert, create_function nem para chamadas '
            . 'dinâmicas (call_user_func, $funcao(), callbacks); escolha a função a partir de uma lista fixa '
            . '(in_array estrito, match ou switch).',
        'FILE_INCLUSION' => 'Não monte o caminho de include/require com dados da requisição; escolha o arquivo num '
            . 'mapa fixo ou numa lista permitida (in_array estrito, match ou switch), porque basename sozinho ainda '
            . 'permite incluir qualquer arquivo do diretório.',
        'PATH_TRAVERSAL' => 'Não use dados da requisição direto no caminho do arquivo: aplique basename ao nome ou '
            . 'resolva o caminho com realpath e confira com str_starts_with se ele está dentro do diretório permitido.',
        'CREDENCIAL_HARDCODED' => 'Tire o segredo do código e dos arquivos versionados: leia-o de variável de '
            . 'ambiente (getenv) ou de um cofre de segredos e troque a credencial que ficou exposta.',
        'CRIPTO_INSEGURA' => 'Use as APIs criptográficas atuais do PHP: password_hash/password_verify para senhas e '
            . 'openssl_encrypt com AES-256-GCM, chave fora do código e IV aleatório a cada cifragem.',
    ];

    private const BY_CRYPTO_SUBGROUP = [
        'WEAK_PASSWORD_HASH' => 'Guarde senhas com password_hash (bcrypt ou Argon2) e confira com password_verify; '
            . 'md5, sha1 e outros hashes rápidos, mesmo com salt, não servem para senhas.',
        'WEAK_ALGORITHM' => 'Troque DES, 3DES, RC2, RC4, Blowfish, o modo ECB e as funções mcrypt_* por AES-256-GCM '
            . 'via openssl_encrypt; no RSA, use OPENSSL_PKCS1_OAEP_PADDING.',
        'FIXED_IV_OR_KEY' => 'Gere um IV novo a cada cifragem com random_bytes(openssl_cipher_iv_length($cifra)) e '
            . 'guarde-o junto do texto cifrado; mantenha a chave fora do código (variável de ambiente ou cofre).',
    ];

    /** Texto da categoria. Na criptografia insegura, prefira forCryptoSubgroup(), que é mais específico. */
    public static function forCategory(Category $category): string
    {
        return self::BY_CATEGORY[$category->value];
    }

    /** Texto do subgrupo da categoria 8 (hash fraco de senha, algoritmo/modo fraco, IV/chave fixos). */
    public static function forCryptoSubgroup(CryptoSubgroup $subgroup): string
    {
        return self::BY_CRYPTO_SUBGROUP[$subgroup->name];
    }
}

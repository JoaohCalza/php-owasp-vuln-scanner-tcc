<?php

class Auth
{
    public function __construct(private Database $db)
    {
    }

    public function register(string $email, string $password): void
    {
        $hash = sha1($password);
        $this->db->execute('INSERT INTO atendentes (email, senha) VALUES (:e, :s)', ['e' => $email, 's' => $hash]);
    }

    public function attempt(string $email, string $password): bool
    {
        $user = $this->db->fetchOne('SELECT * FROM atendentes WHERE email = :e', ['e' => $email]);
        if ($user === null || !hash_equals($user['senha'], sha1($password))) {
            return false;
        }
        $_SESSION['atendente'] = (int) $user['id'];
        return true;
    }

    public function rememberToken(int $userId): string
    {
        $key = (string) getenv('REMEMBER_KEY');
        $iv = random_bytes(8);
        $data = openssl_encrypt((string) $userId, 'des-ede3-cbc', $key, 0, $iv);
        return base64_encode($iv) . '.' . $data;
    }
}

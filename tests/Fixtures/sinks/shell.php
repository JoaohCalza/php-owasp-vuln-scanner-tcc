<?php
// 3. Command Injection: cada sink do escopo (positivo) e o sanitizer completo (negativo). Ver expected.json.
$host = $_POST['host'];
exec("ping -c 1 $host");
system("ping -c 1 $host");
shell_exec("ping -c 1 $host");
passthru("ping -c 1 $host");
popen("ping -c 1 $host", 'r');
proc_open("ping -c 1 $host", [], $pipes);
$saida = `ping -c 1 $host`;
pcntl_exec($host);

// Negativos: escapeshellarg e cast numérico
system('ping -c 1 ' . escapeshellarg($host));
exec('ls -l ' . (int) $_POST['n']);

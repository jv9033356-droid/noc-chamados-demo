<?php
/**
 * Conexão com o banco. As credenciais vêm do arquivo .env,
 * que não é versionado. Use o .env.example como modelo.
 */
$arquivoEnv = __DIR__ . '/.env';
$env = is_file($arquivoEnv) ? parse_ini_file($arquivoEnv, false, INI_SCANNER_RAW) : false;

if (!$env || empty($env['DB_HOST']) || empty($env['DB_NAME']) || empty($env['DB_USER'])) {
    http_response_code(500);
    exit('Configure o arquivo .env a partir do .env.example.');
}

try {
    $conn = mysqli_connect(
        $env['DB_HOST'],
        $env['DB_USER'],
        $env['DB_PASS'] ?? '',
        $env['DB_NAME'],
        (int) ($env['DB_PORT'] ?? 3306)
    );
    mysqli_set_charset($conn, 'utf8mb4');
} catch (mysqli_sql_exception $e) {
    error_log('[NOC] ' . $e->getMessage());
    http_response_code(500);
    exit('Não foi possível conectar ao banco de dados.');
}

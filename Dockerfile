# Imagem da aplicação: PHP 8.3 + extensões (PostgreSQL, zip) + Composer.
# Roda a interface web com o servidor embutido do PHP na porta 8000.
FROM php:8.3-cli

# libarchive-tools (bsdtar): converte .rar em .zip, já que o PHP não lê RAR nativamente
RUN apt-get update \
    && apt-get install -y --no-install-recommends git unzip libpq-dev libzip-dev libarchive-tools \
    && docker-php-ext-install pdo_pgsql zip \
    && rm -rf /var/lib/apt/lists/*

# Psalm/PHPStan consomem bastante memória; upload de projetos .zip/.rar até 100M
RUN printf "memory_limit=2G\nmax_execution_time=600\nupload_max_filesize=100M\npost_max_size=100M\n" \
    > /usr/local/etc/php/conf.d/tcc.ini

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /app

# Servidor embutido do PHP (suficiente para o TCC: um usuário por vez)
CMD ["php", "-S", "0.0.0.0:8000", "-t", "public"]

FROM php:8.2-cli

# نصب درایور MySQL (pdo_mysql)
RUN docker-php-ext-install pdo_mysql

WORKDIR /app

COPY public/ /app/
COPY public/router.php /app/router.php

EXPOSE 80

CMD ["php", "-S", "0.0.0.0:80", "router.php"]
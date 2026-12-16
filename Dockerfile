FROM php:8.2-cli

WORKDIR /app

COPY public/ /app/

# کپی router.php به ریشه
COPY public/router.php /app/router.php

EXPOSE 80

CMD ["php", "-S", "0.0.0.0:80", "router.php"]
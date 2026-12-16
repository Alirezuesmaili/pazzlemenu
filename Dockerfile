FROM php:8.2-cli

WORKDIR /app

# کپی کردن محتوای پوشه public به داخل کانتینر
COPY public/ /app/

EXPOSE 8080

CMD ["php", "-S", "0.0.0.0:8080", "index.php"]
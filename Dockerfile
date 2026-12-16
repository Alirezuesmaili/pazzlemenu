FROM php:8.2-cli

WORKDIR /app

# کپی کردن کل محتوای public به داخل کانتینر
COPY public/ /app/

# سرور داخلی PHP روی پورت 8080
EXPOSE 8080

CMD ["php", "-S", "0.0.0.0:8080", "router.php"]
FROM php:8.2-cli

# نصب درایور MySQL (pdo_mysql)
RUN docker-php-ext-install pdo_mysql

WORKDIR /app

# کپی کردن محتوای public به داخل کانتینر
COPY public/ /app/

# پورت 80 برای Readiness Probe
EXPOSE 80

# اجرای PHP با router.php برای پشتیبانی از مسیریابی سفارشی
CMD ["php", "-S", "0.0.0.0:80", "router.php"]
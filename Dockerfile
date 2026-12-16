FROM php:8.2-cli

WORKDIR /app

# کپی کردن محتوای public به داخل کانتینر
COPY public/ /app/

# سرور داخلی PHP روی پورت 8080
EXPOSE 8080

# اجرای PHP با router.php برای پشتیبانی از مسیریابی سفارشی
CMD ["php", "-S", "0.0.0.0:8080", "router.php"]
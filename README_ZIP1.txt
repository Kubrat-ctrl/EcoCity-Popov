ZIP 1 из 7 — модуль H: БД, модели, сидеры (v0.1.0, часть 1)

1) Распакуйте ZIP в корень репозитория: C:\OSPanel\home\EcoCity-Popov\  (папка ecocity\ сольётся с вашей, подтвердите замену файлов).
2) В ecocity\.env проверьте строки:
   APP_LOCALE=ru
   APP_FALLBACK_LOCALE=ru
   APP_TIMEZONE=UTC
   QUEUE_CONNECTION=database
   MAIL_MAILER=log
   DB_CONNECTION=mysql, DB_HOST=127.0.1.31, DB_DATABASE=ecocity
3) В терминале OSPanel (PHP-8.4), в папке ecocity:
   php artisan config:clear
   php artisan migrate:fresh --seed
   php artisan migrate:rollback --step=999
   php artisan migrate:fresh --seed

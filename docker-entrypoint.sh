#!/bin/bash
set -e

cd /var/www/html

echo ">> تجهيز مجلدات Laravel"

mkdir -p \
    storage/app/public \
    storage/framework/cache/data \
    storage/framework/sessions \
    storage/framework/views \
    storage/logs \
    bootstrap/cache

chmod -R 777 storage bootstrap/cache

echo ">> اكتشاف الحزم"
php artisan package:discover --ansi

echo ">> إعداد Storage Link"

# إذا كان public/storage مجلداً عادياً أو رابطاً قديماً
# نحذفه ثم ننشئ الرابط الصحيح
if [ ! -L public/storage ]; then
    rm -rf public/storage
fi

php artisan storage:link

echo ">> التحقق من Storage Link"
ls -ld public/storage

echo ">> تشغيل الـ migrations"
php artisan migrate --force

# تعبئة البيانات التجريبية مرة واحدة فقط
# إذا لم يوجد أي مستخدم
COUNT=$(php artisan tinker --execute='echo \App\Models\User::count();' 2>/dev/null | tail -n1 | tr -d '[:space:]')

case "$COUNT" in
    0)
        echo ">> تعبئة البيانات التجريبية (seeders)"
        php artisan db:seed --force
        ;;
    ''|*[!0-9]*)
        echo ">> تعذر فحص عدد المستخدمين، تم تخطي الـ seeders"
        ;;
    *)
        echo ">> البيانات موجودة مسبقاً، تم تخطي الـ seeders"
        ;;
esac

echo ">> الـ API يعمل على http://localhost:8000"

exec php artisan serve --host=0.0.0.0 --port=8000

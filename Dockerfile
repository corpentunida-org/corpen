FROM php:8.2-apache
ENV CACHE_BUSTER=2026-07-08-fix


ENV COMPOSER_ALLOW_SUPERUSER=1

RUN apt-get update -y && apt-get install -y \
  git \
  zip \
  unzip \
  curl \
  openssl \
  libjpeg-dev \
  libpng-dev \
  libfreetype6-dev \
  libzip-dev \
  libicu-dev \
  zlib1g-dev \
  tesseract-ocr \
  tesseract-ocr-spa \
  poppler-utils
# tesseract-ocr(-spa) + poppler-utils: lectura automática de comprobantes de pago en Rsv
# (App\Services\Rsv\LectorComprobante). Sin ellos la app funciona, solo sin esa lectura.

# Instalar extensiones de PHP
RUN docker-php-ext-configure gd --with-freetype --with-jpeg \
  && docker-php-ext-install gd zip pdo pdo_mysql intl
RUN docker-php-ext-install bcmath
RUN a2enmod rewrite

RUN curl -sS https://getcomposer.org/installer | php -- --install-dir=/usr/local/bin --filename=composer

ENV NODE_VERSION 18
RUN curl -o- https://raw.githubusercontent.com/nvm-sh/nvm/v0.39.5/install.sh | bash \
  && . ~/.nvm/nvm.sh \
  && nvm install $NODE_VERSION \
  && nvm alias default $NODE_VERSION \
  && nvm use default


RUN docker-php-ext-install pdo_mysql
RUN docker-php-ext-install gd
RUN docker-php-ext-install zip
# Extensiones esenciales para Laravel (MySQL, imágenes, compresión y zip)
RUN docker-php-ext-install pdo_mysql gd zip bcmath

RUN echo "file_uploads = On\n" \
  "memory_limit = 500M\n" \
  "upload_max_filesize = 500M\n" \
  "post_max_size = 500M\n" \
  "max_execution_time = 600\n" \
  > /usr/local/etc/php/conf.d/uploads.ini

WORKDIR /var/www/html
COPY . /var/www/html/

RUN git config --global --add safe.directory /var/www/html

# RUN composer install --optimize-autoloader --no-dev
RUN composer install --optimize-autoloader --no-dev --no-scripts
RUN . ~/.nvm/nvm.sh && npm install
RUN . ~/.nvm/nvm.sh && npm run build

# RUN php artisan view:cache
# RUN php artisan route:cache

RUN chown -R www-data:www-data /var/www/html
RUN chmod 755 /var/www/html
RUN chmod -R 755 /var/www/html/storage

COPY docker/default.conf /etc/apache2/sites-enabled/000-default.conf

# config:cache va aquí (al arrancar el contenedor) y NO como RUN durante el build: .env está en
# .dockerignore y las credenciales reales (BD, tokens, etc.) se inyectan recién en runtime vía
# env_file en docker-compose.yml. Si config:cache corriera en el build, cachearía la config con
# esos valores en null -- la imagen quedaría rota aunque el .env real esté presente al arrancar,
# porque config:cache le dice a Laravel que ya no vuelva a leer el entorno.
#
# El chown/chmod también va aquí (no solo en el build, líneas 60-62) porque docker-compose.yml
# monta el repo completo del host sobre /var/www/html (".:/var/www/html"): ese bind mount tapa
# el dueño que se fijó durante el build, y el dueño real en runtime termina siendo el del
# checkout en el host (root o el usuario de deploy), no www-data. Sin esto, Apache (que corre
# como www-data) no puede escribir vistas compiladas nuevas en storage/framework/views ni nada
# en bootstrap/cache. El CMD corre como root, así que puede corregir el dueño del bind mount
# en cada arranque del contenedor sin depender de que el host ya lo tenga bien.
CMD chown -R www-data:www-data storage bootstrap/cache \
  && chmod -R 775 storage bootstrap/cache \
  && php artisan package:discover --ansi \
  && php artisan config:cache \
  && php artisan route:cache \
  && php artisan view:cache \
  && exec apache2ctl -D FOREGROUND


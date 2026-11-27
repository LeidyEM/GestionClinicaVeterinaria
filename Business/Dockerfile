# ==========================================================================
#  Capa de NEGOCIO (Slim + JWT) - misma estructura que CitasMedicas
#  Contexto de build: raíz del proyecto  ->  docker build -f Business/Dockerfile .
# ==========================================================================
FROM php:8.5-apache

WORKDIR /var/www/html

RUN a2enmod rewrite actions headers

RUN apt-get update \
    && apt-get install -y --no-install-recommends git unzip \
    && rm -rf /var/lib/apt/lists/*

# Composer desde su imagen oficial
COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer

# 1 = instala también phpunit (pruebas unitarias). En producción dejar en 0.
ARG COMPOSER_DEV=1

COPY ./Business/composer.json ./Business/composer.lock ./
RUN if [ "$COMPOSER_DEV" = "1" ]; then \
        composer install --no-interaction --prefer-dist --no-autoloader; \
    else \
        composer install --no-dev --no-interaction --prefer-dist --no-autoloader; \
    fi

# El código se copia dentro de la imagen (en producción no hay volúmenes)
COPY ./Business/public ./public

# La documentación de la API (Swagger, /docs) muestra todas las rutas y ejemplos: en producción
# no se publica. En local se sigue viendo porque docker-compose.yml monta Business/public encima.
# Para incluirla en una imagen: docker build --build-arg MOSTRAR_DOCS=1 ...
ARG MOSTRAR_DOCS=0
RUN if [ "$MOSTRAR_DOCS" != "1" ]; then rm -rf ./public/docs; fi
COPY ./Business/src ./src
COPY ./Business/tests ./tests
COPY ./Business/phpunit.xml ./

RUN if [ "$COMPOSER_DEV" = "1" ]; then composer dump-autoload --optimize; \
    else composer dump-autoload --optimize --no-dev; fi

RUN sed -i 's#DocumentRoot.*$#DocumentRoot /var/www/html/public#' /etc/apache2/sites-enabled/000-default.conf \
    && echo "ServerTokens Prod\nServerSignature Off" > /etc/apache2/conf-enabled/zz-seguridad.conf

# El .env NO se copia: lo genera el entrypoint con variables de entorno o secretos de Docker
COPY ./Business/docker-entrypoint.sh /usr/local/bin/app-entrypoint
RUN sed -i 's/\r$//' /usr/local/bin/app-entrypoint && chmod +x /usr/local/bin/app-entrypoint

ENV PORT=80
EXPOSE 80

ENTRYPOINT ["app-entrypoint"]
CMD ["apache2-foreground"]

# Backend FitVale (PHP 8.3 + Apache) — pronto para o Render (Runtime: Docker)
FROM php:8.3-apache

RUN docker-php-ext-install pdo_mysql \
    && a2enmod rewrite headers \
    && echo "ServerName localhost" >> /etc/apache2/apache2.conf

# O Apache serve apenas a pasta public/ (o código em src/ fica inacessível pela web)
ENV APACHE_DOCUMENT_ROOT=/var/www/html/public
RUN sed -ri -e 's!/var/www/html!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/sites-available/*.conf /etc/apache2/apache2.conf /etc/apache2/conf-available/*.conf \
    && printf '<Directory ${APACHE_DOCUMENT_ROOT}>\n    AllowOverride All\n    Require all granted\n</Directory>\n' > /etc/apache2/conf-available/fitvale.conf \
    && a2enconf fitvale

COPY docker/php.ini /usr/local/etc/php/conf.d/fitvale.ini
COPY docker/entrypoint.sh /usr/local/bin/fitvale-entrypoint
RUN chmod +x /usr/local/bin/fitvale-entrypoint

WORKDIR /var/www/html
COPY . /var/www/html
RUN chown -R www-data:www-data /var/www/html

# O Render informa a porta pela variável PORT (padrão 10000); o entrypoint ajusta o Apache.
ENV PORT=10000
EXPOSE 10000
ENTRYPOINT ["fitvale-entrypoint"]
CMD ["apache2-foreground"]

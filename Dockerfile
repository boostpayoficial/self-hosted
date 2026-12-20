FROM php:8.3-apache

# Habilita módulos do Apache necessários para rotas limpas, headers e CORS
RUN a2enmod rewrite headers expires setenvif

# Configuração do PHP e Apache
COPY docker/php.ini /usr/local/etc/php/conf.d/custom.ini
COPY docker/apache.conf /etc/apache2/sites-available/000-default.conf

# Ajusta ServerName para evitar aviso no log do Apache
RUN echo "ServerName localhost" > /etc/apache2/conf-available/servername.conf \
    && a2enconf servername

# Copia código da aplicação
WORKDIR /var/www/html
COPY . /var/www/html

# Guarda backup do .htaccess de uploads para volumes novos no Easypanel
COPY uploads/.htaccess /opt/uploads-htaccess

# Permissões e entrypoint
COPY docker/entrypoint.sh /usr/local/bin/entrypoint.sh
RUN chmod +x /usr/local/bin/entrypoint.sh \
    && mkdir -p /var/www/html/uploads/_meta \
    && chown -R www-data:www-data /var/www/html/uploads \
    && chmod -R 775 /var/www/html/uploads

EXPOSE 80

HEALTHCHECK --interval=30s --timeout=5s --start-period=10s --retries=3 \
    CMD curl -fsS http://127.0.0.1/api/health.php || exit 1

ENTRYPOINT ["/usr/local/bin/entrypoint.sh"]
CMD ["apache2-foreground"]

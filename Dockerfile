
FROM php:8.3-apache

# Install PHP extensions
RUN apt-get update \
    && apt-get install -y --no-install-recommends \
       libcurl4-openssl-dev \
       libonig-dev \
    && docker-php-ext-install curl mbstring \
    && rm -rf /var/lib/apt/lists/*

# Copy website files
COPY . /var/www/html/

# Copy startup script
COPY docker-entrypoint.sh /usr/local/bin/docker-entrypoint.sh

# Fix Windows line endings and permissions
RUN sed -i 's/\r$//' /usr/local/bin/docker-entrypoint.sh \
    && chmod +x /usr/local/bin/docker-entrypoint.sh

ENV PORT=8080

EXPOSE 8080

# Start Apache using the entrypoint script
CMD ["/usr/local/bin/docker-entrypoint.sh"]

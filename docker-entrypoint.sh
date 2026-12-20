
#!/bin/sh
set -eu

# Get Render's assigned port
port="${PORT:-8080}"

# Validate port
case "$port" in
    ''|*[!0-9]*)
        echo "PORT must be a number." >&2
        exit 1
        ;;
esac

# Configure Apache port
sed -i "s/^Listen 80$/Listen ${port}/" /etc/apache2/ports.conf

sed -i "s/<VirtualHost \*:80>/<VirtualHost *:${port}>/" \
    /etc/apache2/sites-enabled/000-default.conf

# Start Apache
exec apache2-foreground

#!/bin/bash
set -e

# ==============================================================================
# Render Dynamic Port & Apache Reverse Proxy Startup Script
# ==============================================================================

# Render assigns a dynamic port via $PORT (defaults to 10000)
PORT="${PORT:-10000}"
echo "[START] Configuring Apache for Render dynamic port: ${PORT}..."

# 1. Update Apache ports and VirtualHost configuration
sed -i "s/Listen 80/Listen ${PORT}/g" /etc/apache2/ports.conf
sed -i "s/:80/:${PORT}/g" /etc/apache2/sites-available/000-default.conf

# 2. Reverse Proxy & Port 10000 Fixes:
# Prevent Apache from leaking internal :10000 port in redirects
cat << 'EOF' > /etc/apache2/conf-available/render-reverse-proxy.conf
# Critical settings to prevent internal port leaks in redirects
ServerName localhost
UseCanonicalName Off
UseCanonicalPhysicalPort Off

# Ensure Host header from client is preserved
<IfModule mod_headers.c>
    # Respect forwarded protocol from Render load balancer
    SetEnvIf X-Forwarded-Proto "https" HTTPS=on
</IfModule>
EOF

a2enconf render-reverse-proxy

# 3. Allow .htaccess overrides in /var/www/html
sed -i '/<Directory \/var\/www\/>/,/<\/Directory>/ s/AllowOverride None/AllowOverride All/' /etc/apache2/apache2.conf

# 4. Set directory index priority
sed -i 's/DirectoryIndex .*/DirectoryIndex index.php index.html/g' /etc/apache2/mods-enabled/dir.conf 2>/dev/null || true

# 5. Ensure web permissions
chown -R www-data:www-data /var/www/html
chmod -R 755 /var/www/html

echo "[START] Apache configuration successfully initialized on port ${PORT}."
echo "[START] Launching apache2-foreground..."

# Run Apache in foreground
exec apache2-foreground

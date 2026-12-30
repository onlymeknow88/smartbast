#!/bin/bash

# Copy default Nginx configuration
cp /home/default /etc/nginx/sites-enabled/default

# Copy custom PHP configuration
cp /home/php.ini /usr/local/etc/php/conf.d/php.ini

# Install curl
apt-get update --allow-releaseinfo-change && apt-get install -y curl

# Install nvm (Node Version Manager)
curl -o- https://raw.githubusercontent.com/nvm-sh/nvm/master/install.sh | bash

# Export NVM_DIR and load nvm
export NVM_DIR="$HOME/.nvm"
[ -s "$NVM_DIR/nvm.sh" ] && \. "$NVM_DIR/nvm.sh"  # This loads nvm
[ -s "$NVM_DIR/bash_completion" ] && \. "$NVM_DIR/bash_completion"  # This loads nvm bash completion

# Install Node.js v18.20.2
nvm install v18.20.2
nvm use v18.20.2
nvm alias default v18.20.2

# Verify node version
node --version
npm --version

# Set npm configuration for better performance
npm config set fund false
npm config set audit false

# Navigate to application directory
cd /home/site/wwwroot/docapproval

# Install dependencies with production optimizations
npm ci --only=production --no-audit --no-fund

# Build assets with increased memory
export NODE_OPTIONS="--max-old-space-size=4096"
npm run build

# Clear npm cache to free up space
npm cache clean --force

# Install support for webp file conversion
apt-get install -y libfreetype6-dev \
                libjpeg62-turbo-dev \
                libpng-dev \
                libwebp-dev \
        && docker-php-ext-configure gd --with-freetype --with-webp  --with-jpeg
docker-php-ext-install gd

# Create errors directory and 404.html file
mkdir -p /var/www/html/errors
cat <<EOF > /var/www/html/errors/404.html
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Page Not Found</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            text-align: center;
            padding-top: 50px;
        }
        h1 {
            color: #333;
        }
        p {
            color: #666;
        }
    </style>
</head>
<body>
    <h1>404 - Page Not Found</h1>
    <p>Oops! The page you are looking for does not exist.</p>
    <p><a href="/">Return to Home Page</a></p>
</body>
</html>
EOF

# Update Nginx configuration to use the custom 404 page
sed -i '/location \//a error_page 404 /errors/404.html;' /etc/nginx/sites-enabled/default
sed -i '/location \//a location = /errors/404.html { internal; }' /etc/nginx/sites-enabled/default

# Restart nginx
service nginx restart

# Run Laravel artisan commands
php /home/site/wwwroot/docapproval/artisan cache:clear
php /home/site/wwwroot/docapproval/artisan route:cache
php /home/site/wwwroot/docapproval/artisan config:cache
php /home/site/wwwroot/docapproval/artisan view:cache

# Handle Crontab
CRONTAB_FILE="/home/crontab.txt"

# Check if the crontab file exists
if [ -f "$CRONTAB_FILE" ]; then
    # Install cron if not already installed
    apt-get install -y cron

    # Start the cron service
    service cron start

    # Load the crontab from the file
    crontab "$CRONTAB_FILE"
    echo "Crontab loaded successfully."
else
    echo "Crontab file not found at $CRONTAB_FILE"
fi

# Uncomment next line if you don't have S3 or Blob storage
# php /home/site/wwwroot/docapproval/artisan storage:link

# Turn off maintenance mode
# php /home/site/wwwroot/docapproval/artisan up

# Run worker in the background
# nohup php /home/site/wwwroot/docapproval/artisan queue:work &

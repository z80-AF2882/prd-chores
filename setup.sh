#!/usr/bin/env bash
set -euo pipefail

SITE_NAME="chores"
PROJECT_ROOT="/mnt/c/Work/prd-chores"
DOCROOT="$PROJECT_ROOT/pub"
CONF="/etc/apache2/sites-available/${SITE_NAME}.conf"

DB_NAME="chores"
DB_USER="chores"
DB_PASS="chores"

sudo apt update
sudo DEBIAN_FRONTEND=noninteractive apt install -y \
  apache2 \
  software-properties-common \
  ca-certificates \
  lsb-release \
  apt-transport-https \
  curl \
  git \
  unzip

sudo apt update

sudo DEBIAN_FRONTEND=noninteractive apt install -y \
  php8.5 \
  libapache2-mod-php8.5 \
  php8.5-cli \
  php8.5-common \
  php8.5-pgsql \
  php8.5-mbstring \
  php8.5-xml \
  php8.5-curl \
  php8.5-zip \
  php8.5-intl \
  php8.5-xdebug \
  postgresql \
  postgresql-contrib

# Fix typo guard if copied from older script
sudo DEBIAN_FRONTEND=noninteractive apt install -y postgresql-contrib

# Composer
if ! command -v composer >/dev/null 2>&1; then
  curl -sS https://getcomposer.org/installer | \
    sudo php -- --install-dir=/usr/local/bin --filename=composer
fi

sudo a2enmod rewrite >/dev/null
sudo a2enmod php8.5 >/dev/null

for dir in "$PROJECT_ROOT" "$DOCROOT" ; do
  if [ ! -d "$dir" ]; then
    echo "ERROR: Missing directory: $dir"
    exit 1
  fi
done

if [ ! -f "$PROJECT_ROOT/composer.json" ]; then
  echo "ERROR: Missing composer.json in $PROJECT_ROOT"
  exit 1
fi

sudo tee "$CONF" >/dev/null <<APACHECONF
Alias /chores "$DOCROOT"

<Directory "$DOCROOT">
    Options Indexes FollowSymLinks
    AllowOverride All
    Require all granted
    DirectoryIndex index.php index.html
</Directory>
APACHECONF

sudo a2ensite "$SITE_NAME.conf" >/dev/null

if command -v systemctl >/dev/null 2>&1 && systemctl list-unit-files postgresql.service >/dev/null 2>&1; then
  sudo systemctl restart postgresql
else
  sudo service postgresql restart
fi

sudo -u postgres psql <<SQL
DO \$\$
BEGIN
   IF NOT EXISTS (SELECT FROM pg_roles WHERE rolname = '$DB_USER') THEN
      CREATE ROLE $DB_USER LOGIN PASSWORD '$DB_PASS';
   ELSE
      ALTER ROLE $DB_USER WITH LOGIN PASSWORD '$DB_PASS';
   END IF;
END
\$\$;

SELECT 'CREATE DATABASE $DB_NAME OWNER $DB_USER'
WHERE NOT EXISTS (SELECT FROM pg_database WHERE datname = '$DB_NAME')\\gexec

GRANT ALL PRIVILEGES ON DATABASE $DB_NAME TO $DB_USER;
SQL

# Composer install
cd "$PROJECT_ROOT"
composer install

# Optional SQL import
if [ -d "$PROJECT_ROOT/assets/sql" ]; then
  for sql in "$PROJECT_ROOT"/assets/sql/*.sql; do
    [ -e "$sql" ] || continue
    echo "Importing SQL: $sql"
    PGPASSWORD="$DB_PASS" psql -h localhost -U "$DB_USER" -d "$DB_NAME" -f "$sql"
  done
fi

WIN_HOST_IP="$(ip route | awk '/default/ {print $3; exit}')"

sudo tee /etc/php/8.5/mods-available/xdebug.ini >/dev/null <<XDEBUGCONF
zend_extension=xdebug.so

xdebug.mode=debug,develop
xdebug.start_with_request=trigger
xdebug.client_host=$WIN_HOST_IP
xdebug.client_port=9003
xdebug.idekey=PHPSTORM
xdebug.discover_client_host=0
XDEBUGCONF

sudo phpenmod -v 8.5 xdebug

if command -v systemctl >/dev/null 2>&1 && systemctl list-unit-files apache2.service >/dev/null 2>&1; then
  sudo systemctl restart apache2
else
  sudo service apache2 restart
fi

echo
echo "Ready:"
echo "  App:      http://localhost/chores"
echo "  Root:     $PROJECT_ROOT"
echo "  Web root: $DOCROOT"
echo "  PHP:      $(php -v | head -n1)"
echo "  Composer: $(composer --version)"
echo "  DB:       postgresql://chores:chores@localhost:5432/chores"
echo "  Xdebug:   port 9003, idekey PHPSTORM"
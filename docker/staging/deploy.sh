#!/usr/bin/env bash
set -Eeuo pipefail
umask 077

if [[ $# -ne 3 ]]; then
    printf 'Usage: deploy.sh APP_IMAGE_DIGEST PROXY_IMAGE_DIGEST REGISTRY_USER\n' >&2
    exit 1
fi

app_image=$1
proxy_image=$2
registry_user=$3
image_pattern='^ghcr\.io/[a-z0-9_.-]+/[a-z0-9_.-]+/staging-'
if [[ ! $app_image =~ ${image_pattern}app@sha256:[a-f0-9]{64}$ ]] \
    || [[ ! $proxy_image =~ ${image_pattern}proxy@sha256:[a-f0-9]{64}$ ]] \
    || [[ ! $registry_user =~ ^[A-Za-z0-9_-]+$ ]]; then
    printf 'Invalid image digest or registry user.\n' >&2
    exit 1
fi

deployment_root=/srv/warung-komok
release_dir=$(cd -- "$(dirname -- "${BASH_SOURCE[0]}")" && pwd)
revision=$(basename -- "$release_dir")
if [[ ! $revision =~ ^[a-f0-9]{40}$ ]] || [[ $release_dir != "$deployment_root/releases/$revision" ]]; then
    printf 'Run the script from /srv/warung-komok/releases/COMMIT_SHA/deploy.sh.\n' >&2
    exit 1
fi

exec 9>"$deployment_root/deploy.lock"
flock -n 9 || { printf 'Another deployment is running.\n' >&2; exit 1; }

export STAGING_APP_IMAGE=$app_image
export STAGING_PROXY_IMAGE=$proxy_image
export DOCKER_CONFIG
DOCKER_CONFIG=$(mktemp -d)
trap 'rm -rf -- "$DOCKER_CONFIG"' EXIT
trap 'printf "Deployment failed; inspect the containers and backup before retrying.\n" >&2' ERR

compose() {
    docker compose --env-file "$deployment_root/.env.staging" \
        -f "$release_dir/docker-compose.staging.yml" "$@"
}

compose config --quiet
domain=$(compose config --format json | python3 -c 'import json,sys; print(json.load(sys.stdin)["services"]["proxy"]["environment"]["STAGING_DOMAIN"])')
if [[ ! $domain =~ ^[A-Za-z0-9]([A-Za-z0-9.-]*[A-Za-z0-9])?$ ]]; then
    printf 'Invalid STAGING_DOMAIN.\n' >&2
    exit 1
fi
compose config --format json | python3 -c 'import json,re,sys; value=json.load(sys.stdin)["services"]["proxy"]["environment"]["CLOUDFLARE_ORIGIN_TOKEN"]; sys.exit(0 if re.fullmatch("[0-9a-f]{64}", value) else 1)' \
    || { printf 'CLOUDFLARE_ORIGIN_TOKEN must be 64 lowercase hexadecimal characters.\n' >&2; exit 1; }

docker login ghcr.io --username "$registry_user" --password-stdin
compose pull app proxy database
compose up -d --wait --wait-timeout 180 database

mkdir -p "$deployment_root/backups"
backup_prefix="$deployment_root/backups/$(date -u +%Y%m%dT%H%M%SZ)-$revision"

if [[ -n $(compose ps --status running -q app) ]]; then
    compose exec -T app php artisan down --retry=10 --no-interaction
    compose stop app
fi

# Credentials are expanded by the container's shell, not the host shell.
# shellcheck disable=SC2016
compose exec -T database sh -c 'MYSQL_PWD="$MYSQL_PASSWORD" mysqldump --single-transaction --no-tablespaces -u"$MYSQL_USER" "$MYSQL_DATABASE"' \
    | gzip > "$backup_prefix.sql.gz"
compose run --rm --no-deps --entrypoint tar app -czf - -C /var/www/html/storage app \
    > "$backup_prefix.storage.tar.gz"

compose run --rm --no-deps app php artisan migrate --force --no-interaction
if [[ -f "$deployment_root/.env.owner" ]]; then
    compose run --rm --no-deps seed
fi
compose up -d --wait --wait-timeout 120 app
compose exec -T app php artisan optimize --no-interaction
compose exec -T app php artisan up --no-interaction
compose run --rm --no-deps proxy nginx -t
compose up -d --force-recreate proxy
# Probe inside Nginx; the public listener accepts Cloudflare traffic only.
# shellcheck disable=SC2016
compose exec -T proxy sh -c 'attempt=0; until wget -q -O /dev/null http://127.0.0.1:8080/up; do attempt=$((attempt + 1)); [ "$attempt" -lt 15 ] || exit 1; sleep 2; done'

printf 'STAGING_APP_IMAGE=%s\nSTAGING_PROXY_IMAGE=%s\n' "$app_image" "$proxy_image" > "$release_dir/images.env"
ln -sfn -- "$release_dir" "$deployment_root/current"
printf 'Staging deployed: %s\n' "$revision"

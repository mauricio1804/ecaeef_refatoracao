#!/usr/bin/env bash
#
# Publica a versão mais recente do CAEEF no servidor.
#
# Uso (na pasta do projeto, no servidor):
#   ./deploy.sh                 # atualiza a partir da branch atual
#   ./deploy.sh main            # atualiza a partir da branch "main"
#
# O que faz, em ordem:
#   1. confere se o .env está pronto para produção (para antes de mexer em qualquer coisa);
#   2. coloca o sistema em manutenção;
#   3. baixa o código (só avança a branch: nunca descarta alterações locais);
#   4. instala as dependências e gera o CSS/JS;
#   5. faz backup do banco e roda as migrations;
#   6. atualiza as perguntas dos questionários (não cria usuários em produção);
#   7. recria os caches, devolve storage/ e bootstrap/cache/ ao usuário do site (se rodar como root)
#      e tira o sistema da manutenção.
#
# Se algum passo falhar, o script para e o sistema FICA em manutenção, para ninguém usar
# uma versão pela metade. Corrija o problema e rode de novo, ou libere com: php artisan up

set -euo pipefail

cd "$(dirname "$0")"

BRANCH="${1:-$(git rev-parse --abbrev-ref HEAD)}"

step() { printf '\n==> %s\n' "$1"; }
fail() { printf '\nERRO: %s\n' "$1" >&2; exit 1; }

# Usuário do servidor web (Nginx + PHP-FPM). Pode ser trocado com: WEB_USER=nginx ./deploy.sh
WEB_USER="${WEB_USER:-www-data}"

fix_permissions() {
    # Rodando como root, os comandos acima criam arquivos de root em storage/ e bootstrap/cache/
    # (logs, views compiladas, caches). O site roda como WEB_USER e não conseguiria regravá-los.
    if [ "$(id -u)" -eq 0 ] && id "${WEB_USER}" >/dev/null 2>&1; then
        chown -R "${WEB_USER}:${WEB_USER}" storage bootstrap/cache
    fi
}

on_error() {
    fix_permissions || true
    printf '\nERRO: o deploy parou na linha %s. O sistema continua em manutenção.\n' "$1" >&2
    printf 'Depois de corrigir, rode ./deploy.sh de novo ou libere o acesso com: php artisan up\n' >&2
}

# ---------------------------------------------------------------------------------------------
step "Conferindo o .env"

[ -f .env ] || fail "arquivo .env não encontrado. Copie o .env.production.example para .env e preencha."

env_value() {
    # Lê uma variável do .env, sem aspas e sem comentários no fim da linha.
    grep -E "^$1=" .env | tail -n 1 | cut -d '=' -f 2- | sed -e 's/[[:space:]]#.*$//' -e 's/^"//' -e 's/"$//' -e "s/^'//" -e "s/'$//"
}

[ "$(env_value APP_ENV)" = "production" ] || fail "APP_ENV precisa ser production no .env."
[ "$(env_value APP_DEBUG)" = "false" ] || fail "APP_DEBUG precisa ser false no .env (com true, erros mostram senhas e dados dos alunos)."
[ -n "$(env_value APP_KEY)" ] || fail "APP_KEY vazio. Gere uma vez com: php artisan key:generate (e guarde o .env em local seguro)."

if [ -n "$(git status --porcelain --untracked-files=no)" ]; then
    fail "há arquivos do projeto alterados direto no servidor (veja git status). Resolva antes de publicar."
fi

# ---------------------------------------------------------------------------------------------
step "Entrando em manutenção"

php artisan down --retry=60 || true
trap 'on_error $LINENO' ERR

# ---------------------------------------------------------------------------------------------
step "Baixando o código da branch ${BRANCH}"

git fetch origin "${BRANCH}"
git checkout "${BRANCH}"
git merge --ff-only "origin/${BRANCH}"

# ---------------------------------------------------------------------------------------------
step "Instalando dependências"

composer install --no-dev --prefer-dist --optimize-autoloader --no-interaction
npm ci
npm run build

# ---------------------------------------------------------------------------------------------
step "Backup do banco de dados"

BACKUP_DIR="storage/app/private/backups"
mkdir -p "${BACKUP_DIR}"
BACKUP_FILE="${BACKUP_DIR}/antes-do-deploy-$(date +%Y-%m-%d_%H-%M-%S).sql.gz"

if [ "$(env_value DB_CONNECTION)" = "mysql" ] && command -v mysqldump >/dev/null 2>&1; then
    MYSQL_PWD="$(env_value DB_PASSWORD)" mysqldump \
        --single-transaction --no-tablespaces --routines \
        -h "$(env_value DB_HOST)" -P "$(env_value DB_PORT)" \
        -u "$(env_value DB_USERNAME)" "$(env_value DB_DATABASE)" | gzip > "${BACKUP_FILE}"
    chmod 600 "${BACKUP_FILE}"
    echo "Backup salvo em ${BACKUP_FILE}"
else
    echo "AVISO: mysqldump não encontrado (ou banco não é MySQL). Backup NÃO foi feito."
    read -r -p "Continuar mesmo assim? [s/N] " answer
    [ "${answer}" = "s" ] || [ "${answer}" = "S" ] || fail "deploy cancelado: faça o backup e rode de novo."
fi

# ---------------------------------------------------------------------------------------------
step "Atualizando o banco"

php artisan migrate --force
php artisan db:seed --force   # em produção só sincroniza os questionários

# ---------------------------------------------------------------------------------------------
step "Recriando caches"

[ -e public/storage ] || php artisan storage:link
php artisan optimize:clear
php artisan optimize

# ---------------------------------------------------------------------------------------------
step "Saindo da manutenção"

fix_permissions
trap - ERR
php artisan up

printf '\nDeploy concluído: %s (%s)\n' "${BRANCH}" "$(git rev-parse --short HEAD)"

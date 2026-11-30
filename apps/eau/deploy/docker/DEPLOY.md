# Déploiement — Bproo Eau

Même VPS que Bproo School (`nossitech.com`), stack Docker séparée. L'école n'est pas modifiée.

Le compte SSH du serveur est `nossi_deployer` (pas `bproo`). L'adresse publique de ce VPS est `51.222.81.51`.

## DNS

Créer un enregistrement A :

`eau.nossitech.com` → `51.222.81.51`

## Installation

Depuis `apps/eau`, après avoir copié les sources sur le serveur dans `/opt/nossitech-projets/apps/eau` :

```bash
cd /opt/nossitech-projets/apps/eau/deploy/docker
test -f .env.production || cp .env.production.example .env.production
# Renseigner APP_KEY et EAU_ADMIN_PASSWORD
docker compose -p eau -f docker-compose.prod.yml up -d --build
```

Ajouter dans le Caddyfile de l'école (`apps/school/deploy/docker/Caddyfile`) :

```
eau.nossitech.com {
	encode gzip zstd
	reverse_proxy eau-web-1:80
}
```

Puis : `docker exec vps-proxy-caddy-1 caddy reload --config /etc/caddy/Caddyfile`

La base SQLite et les fichiers restent dans les volumes Docker `eau_eau-database` et `eau_eau-storage`.

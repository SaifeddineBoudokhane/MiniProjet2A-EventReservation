# Gestion d'événements et réservations (Symfony 8)

## Description du projet
- Application Symfony 8 permettant d'afficher des événements, de consulter leur fiche détaillée et de réserver une place en ligne (décrément du nombre de places restantes et blocage des événements passés).
- Authentification par compte utilisateur classique (inscription/connexion) et espace d'administration séparé pour les profils `ROLE_ADMIN`.
- Back-office : création/édition/suppression d'événements, consultation des réservations par événement et suppression d'une réservation.
- Front-office : liste des événements (à venir / passés), fiche événement avec formulaire de réservation (nom, email, téléphone).

## Technologies utilisées
- PHP >= 8.4
- Symfony 8 (FrameworkBundle, Security, Form, Validator, Twig)
- Doctrine ORM + Doctrine Migrations
- Twig pour les vues
- Docker Compose (service de base Postgres fourni) — ajuster `DATABASE_URL` si vous l'utilisez

## Consignes d'installation
1) **Prérequis** : PHP 8.4+, Composer 2, une base de données (MySQL 8 par défaut dans `.env`, ou Postgres si vous alignez `DATABASE_URL` sur le `compose.yaml`), extension OpenSSL, et éventuellement Docker si vous utilisez le service Postgres fourni.

2) **Cloner puis créer votre configuration locale**
```bash
cp .env .env.local   # et définir vos valeurs locales
```
- Définir `APP_SECRET`.
- Choisir votre SGBD :
  - MySQL (par défaut) : `DATABASE_URL="mysql://root:@127.0.0.1:3306/event_reservation?serverVersion=8.0&charset=utf8mb4"`
  - Postgres (si vous utilisez `docker compose up -d database`) : `DATABASE_URL="postgresql://app:!ChangeMe!@127.0.0.1:5432/app?serverVersion=16&charset=utf8"`

3) **Installer les dépendances PHP**
```bash
composer install
```

4) **(Optionnel) Démarrer la base Postgres via Docker**
```bash
docker compose up -d database
```

5) **Préparer la base de données**
```bash
php bin/console doctrine:database:create
php bin/console doctrine:migrations:migrate --no-interaction
```

6) **Créer un compte administrateur**
- Générer un mot de passe haché :
```bash
php bin/console security:hash-password
```
- Insérer l'admin dans la table `admin` (exemple) :
```sql
INSERT INTO admin (username, password) VALUES ('admin', '<votre_hash_genere>');
```

7) **Lancer l'application**
```bash
# Assurez-vous que la base de données est démarrée
symfony server:start -d  # ou bien php -S 127.0.0.1:8000 -t public
```

## Utilisation
- **Front-office (utilisateurs)** : http://127.0.0.1:8000
  - Créer un compte via `/register`, se connecter via `/login`.
  - Parcourir les événements à venir et passés, ouvrir la fiche d'un événement, réserver une place (nom/email/téléphone) tant qu'il reste des sièges et que la date n'est pas dépassée.
- **Espace admin (ROLE_ADMIN)** : http://127.0.0.1:8000/admin/login
  - Créer/éditer/supprimer des événements (titre, description, date, lieu, places, image).
  - Voir les réservations par événement, supprimer une réservation si besoin.
- **Sécurité** : l'accès admin exige un compte dans la table `admin`; les routes publiques exigent une authentification utilisateur.

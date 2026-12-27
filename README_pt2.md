# 🚗 Kraya — Application de gestion de location de voitures

## 📌 Présentation

**Kraya** est une application web de gestion destinée à une agence fictive de location de voitures située à Nador.

L'objectif du projet est de faciliter la gestion quotidienne de l'agence en centralisant les informations relatives aux clients, aux véhicules, aux réservations, aux paiements et aux entretiens.

L'application permet de gérer les différentes opérations à travers une interface simple et intuitive.

## 🎯 Fonctionnalités

### 👥 Gestion des clients
- Ajouter un nouveau client.
- Modifier les informations d'un client.
- Supprimer un client lorsque cela est autorisé.
- Rechercher un client par son nom ou son prénom.
- Valider les informations saisies.

### 🚘 Gestion des véhicules
- Ajouter un véhicule.
- Modifier ses informations.
- Supprimer un véhicule lorsque cela est autorisé.
- Consulter la liste des véhicules.
- Vérifier les informations et les contraintes liées aux véhicules.

### 📅 Gestion des réservations
- Créer une réservation en sélectionnant un client et un véhicule.
- Modifier les informations d'une réservation.
- Consulter la liste des réservations.
- Gérer les dates, le prix, la caution et le statut.
- Afficher les informations du client et du véhicule associés.

### 💳 Gestion des paiements
- Enregistrer un paiement lié à une réservation.
- Consulter les paiements.
- Gérer la date, le montant et le mode de paiement.
- Vérifier le montant restant à payer.

### 🔧 Gestion des entretiens
- Ajouter un entretien pour un véhicule.
- Consulter les entretiens programmés.
- Enregistrer le type d'entretien, la date prévue et le coût.

## 🛠️ Technologies utilisées

- **HTML5** : structure des pages.
- **Tailwind CSS** : mise en forme et interface responsive.
- **PHP** : traitement des formulaires et logique métier.
- **MySQL** : gestion et stockage des données.
- **PDO** : connexion à la base de données et exécution des requêtes SQL.
- **JavaScript** : interactions côté client.
- **Git & GitHub** : gestion des versions du projet.
- **XAMPP** : environnement de développement local.

## 🗂️ Structure du projet

```text
kraya-starter/
│
├── actions/
│   ├── client_actions.php
│   ├── vehicule_actions.php
│   ├── reservation_actions.php
│   ├── paiement_actions.php
│   └── entretien_actions.php
│
├── config/
│   └── db.php
│
├── images/
│
├── index.php
│
├── schema.sql
├── seed.sql
├── queries.sql
│
└── README.md
```

## ⚙️ Installation et configuration

### 1. Prérequis

- PHP 8 ou une version compatible avec le projet.
- MySQL.
- XAMPP.
- Un navigateur web.
- Git.

### 2. Cloner le projet

```bash
git clone https://github.com/karimaa-ab/Kari-pt2.git
```

### 3. Placer le projet dans XAMPP

Copier le dossier du projet dans :

```text
C:\xampp\htdocs\
```

### 4. Démarrer les services

Ouvrir XAMPP et démarrer :

- Apache
- MySQL

### 5. Créer la base de données

Ouvrir phpMyAdmin ou le terminal MySQL et créer la base de données :

```sql
CREATE DATABASE kari
CHARACTER SET utf8mb4
COLLATE utf8mb4_unicode_ci;
```

Importer ensuite les fichiers SQL dans cet ordre :

1. `schema.sql` : création des tables et des contraintes.
2. `seed.sql` : insertion des données de test.

### 6. Configurer la connexion

Vérifier les paramètres de connexion dans :

```text
config/db.php
```

Les paramètres utilisés dans l'environnement local sont :

```php
$host = "localhost";
$port = 3306;
$dbname = "kari";
$username = "root";
$password = "";
```

Adapter ces paramètres selon la configuration de MySQL.

### 7. Lancer l'application

Ouvrir le navigateur et accéder à :

```text
http://localhost/kraya-starter/
```

## 🔐 Sécurité et validation

Plusieurs mesures sont utilisées pour sécuriser les traitements :

- Utilisation de **PDO et des requêtes préparées** pour limiter les risques d'injection SQL.
- Utilisation de `htmlspecialchars()` pour échapper les données affichées et limiter les risques de XSS.
- Validation des données reçues depuis les formulaires.
- Vérification des contraintes avant certaines opérations en base de données.
- Gestion des erreurs avec des messages adaptés à l'utilisateur.
- Journalisation des erreurs techniques avec `error_log()`.

## 🗄️ Base de données

La base de données `kari` contient cinq tables principales :

| Table | Description |
|---|---|
| `client` | Informations des clients |
| `vehicule` | Informations des véhicules |
| `reservation` | Réservations effectuées |
| `paiement` | Paiements associés aux réservations |
| `entretien` | Entretiens des véhicules |

Les relations entre les tables sont assurées par des clés étrangères et des contraintes d'intégrité.

## 📚 Contexte pédagogique

Ce projet a été réalisé dans le cadre de la formation en développement web à **YouCode Nador**.

Il permet de mettre en pratique :
- La manipulation d'une base de données relationnelle avec MySQL.
- Le développement backend avec PHP procédural.
- L'utilisation de PDO.
- Les opérations CRUD.
- La gestion des relations entre plusieurs tables.
- La validation et la sécurisation des données.
- Le travail avec Git et GitHub.

## 👩‍💻 Réalisation

**Développeuse :** Karima Abouhafsse

**Formation :** YouCode Nador — Développement Web

**Projet :** Kraya — Gestion de location de voitures
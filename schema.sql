-- Création de la table client
USE kari;
create table IF NOT EXISTS client (
    ref_carnet VARCHAR(10) PRIMARY KEY,
    nom VARCHAR(100) NOT NULL,
    prenom VARCHAR(100) NOT NULL,
    telephone VARCHAR(20) NOT NULL,
    email VARCHAR(150),
    ville VARCHAR(100),
    date_permis DATE,
    source VARCHAR(50),
    remarque TEXT,
    CONSTRAINT uq_client_telephone UNIQUE (telephone)
);
-- creation de la table vehicule
CREATE TABLE IF NOT EXISTS vehicule (
    immatriculation VARCHAR(20) PRIMARY KEY,
    marque VARCHAR(50) NOT NULL,
    modele VARCHAR(100) NOT NULL,
    annee INT NOT NULL,
    carburant VARCHAR(30) NOT NULL,
    couleur VARCHAR(30),
    prix_jour_centimes INT NOT NULL,
    kilometrage INT NOT NULL,
    CONSTRAINT chk_prix_vehicule CHECK (
        prix_jour_centimes BETWEEN 20000 AND 80000
    )
);
-- creation de la table reservation
CREATE TABLE IF NOT EXISTS reservation(
    ref VARCHAR(10) PRIMARY KEY,
    telephone_client VARCHAR(20) NOT NULL,
    immatriculation VARCHAR(20) NOT NULL,
    date_debut DATE NOT NULL,
    date_fin DATE NOT NULL,
    prix_jour_centimes INT NOT NULL,
    caution_centimes INT NOT NULL,
    statut VARCHAR(20) NOT NULL DEFAULT 'en_attente',
    date_creation DATE NOT NULL DEFAULT (CURRENT_DATE),
    note TEXT,
    CONSTRAINT fk_reservation_client FOREIGN KEY (telephone_client) REFERENCES client(telephone),
    CONSTRAINT fk_reservation_vehicule FOREIGN KEY (immatriculation) REFERENCES vehicule(immatriculation) ON DELETE RESTRICT,
    CONSTRAINT chk_dates_reservation CHECK (date_fin > date_debut),
    CONSTRAINT chk_prix_reservation CHECK (
        prix_jour_centimes BETWEEN 20000 AND 80000
    ),
    CONSTRAINT chk_caution_reservation CHECK (
        caution_centimes BETWEEN 0 AND 500000
    ),
    CONSTRAINT chk_statut_reservation CHECK (
        statut IN (
            'en_attente',
            'confirmee',
            'en_cours',
            'terminee',
            'annulee'
        )
    ),
    CONSTRAINT uq_client_date UNIQUE (telephone_client, date_debut)
);
/* Création de la table paiement */
CREATE TABLE IF NOT EXISTS paiement(
    ref VARCHAR(10) PRIMARY KEY,
    ref_reservation VARCHAR(10) NOT NULL,
    date_paiement DATE NOT NULL,
    montant_centimes INT NOT NULL,
    mode VARCHAR(20) NOT NULL,
    CONSTRAINT fk_paiement_reservation FOREIGN KEY (ref_reservation) REFERENCES reservation(ref) ON DELETE CASCADE,
    CONSTRAINT chk_montant_paiement CHECK (montant_centimes > 0),
    CONSTRAINT chk_mode_paiement CHECK (mode IN ('especes', 'carte', 'virement'))
);
/* creation du tableau entetien */
CREATE TABLE IF NOT EXISTS entretien(
    ref VARCHAR(10) PRIMARY KEY,
    immatriculation VARCHAR(20) NOT NULL,
    type VARCHAR(100) NOT NULL,
    date_prevue DATE NOT NULL,
    date_realisee DATE,
    cout_centimes INT NOT NULL,
    detail TEXT,
    CONSTRAINT fk_entretien_vehicule FOREIGN KEY (immatriculation) REFERENCES vehicule(immatriculation),
    CONSTRAINT chk_cout_entretien CHECK (cout_centimes >= 0)
);
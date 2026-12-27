<?php

function handleVehiculeActions(PDO $pdo) {
    $errors = [];

    if (isset($_POST['ajouter_vehicule'])) {

        $immatriculation = trim($_POST['immatriculation']);
        $marque = trim($_POST['marque']);
        $modele = trim($_POST['modele']);
        $annee = $_POST['annee'];
        $carburant = trim($_POST['carburant']);
        $couleur = trim($_POST['couleur']);
        $prix_jour_centimes = $_POST['prix_jour_centimes'];
        $kilometrage = $_POST['kilometrage'];
        $ancienne_immatriculation = trim($_POST['ancienne_immatriculation'] ?? '');

        if (!preg_match('/^[0-9]{5}-[A-Z]-[0-9]$/', $immatriculation)) {
            $errors['immatriculation'] = 'Le format doit être 12345-A-6.';
        }

        $prix = filter_var($prix_jour_centimes, FILTER_VALIDATE_INT, [
            'options' => [
                'min_range' => 20000,
                'max_range' => 80000
            ]
        ]);

        if ($prix === false) {
            $errors['prix_jour_centimes'] = 'Le prix doit être un entier entre 20000 et 80000 centimes.';
        }        
        if (empty($errors)) {
          try{
            if($ancienne_immatriculation !== ''){
                $sql = "UPDATE vehicule SET immatriculation = :nouvelle_immatriculation, marque = :marque, modele = :modele, annee = :annee, carburant = :carburant, couleur = :couleur, prix_jour_centimes = :prix_jour_centimes, kilometrage = :kilometrage
                    WHERE immatriculation = :ancienne_immatriculation";
                $stmt = $pdo->prepare($sql);

                $stmt->execute([
                    ':nouvelle_immatriculation' => $immatriculation,
                    ':marque' => $marque,
                    ':modele' => $modele,
                    ':annee' => $annee,
                    ':carburant' => $carburant,
                    ':couleur' => $couleur !== '' ? $couleur : null,
                    ':prix_jour_centimes' => $prix,
                    ':kilometrage' => $kilometrage,
                    ':ancienne_immatriculation' => $ancienne_immatriculation
                ]);
            }else{
                $sql = "INSERT INTO vehicule ( immatriculation, marque, modele,annee, carburant, couleur,prix_jour_centimes,kilometrage)
                    VALUES (:immatriculation, :marque, :modele, :annee, :carburant, :couleur, :prix_jour_centimes, :kilometrage)";

                $stmt = $pdo->prepare($sql);
                $stmt->execute([
                    ':immatriculation' => $immatriculation,
                    ':marque' => $marque,
                    ':modele' => $modele,
                    ':annee' => $annee,
                    ':carburant' => $carburant,
                    ':couleur' => $couleur !== '' ? $couleur : null,
                    ':prix_jour_centimes' => $prix,
                    ':kilometrage' => $kilometrage
                ]);
            }
            redirect('index.php');
          }catch(PDOException $e){
            if ($e->getCode() === '23000') {
                $errors['immatriculation'] = 'Cette immatriculation existe déjà.';
            } else {
                error_log($e->getMessage());
                $errors['general'] = 'Une erreur est survenue lors de l’enregistrement du véhicule.';
            }
          }     

        }
    }
    if (isset($_POST['supprimer_vehicule'])) {
        $immatriculation = $_POST['immatriculation_supprimer'] ?? '';
        try {
            // Vérifier si le véhicule possède des réservations
            $stmt = $pdo->prepare('SELECT COUNT(*) FROM reservation WHERE immatriculation = :immatriculation');
            $stmt->execute([':immatriculation' => $immatriculation]);
            $nbReservations = $stmt->fetchColumn();
            if ($nbReservations > 0) {
                $errors['suppression'] = 'Impossible de supprimer ce véhicule car il possède des réservations.';
            } else {
                // Supprimer le véhicule
                $stmt = $pdo->prepare( 'DELETE FROM vehicule WHERE immatriculation = :immatriculation' );
                $stmt->execute([':immatriculation' => $immatriculation]);
                redirect('index.php');
            }
        } catch (PDOException $e) {
            error_log($e->getMessage());
            $errors['suppression'] = 'Une erreur est survenue lors de la suppression du véhicule.';
        }
    }
    return $errors;
}
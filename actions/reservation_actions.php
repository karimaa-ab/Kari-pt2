<?php

function handleReservationActions(PDO $pdo) {

    $errors = [];

    if (isset($_POST['ajouter_reservation'])) {
        // Récupération des données
        $ref = trim($_POST['ref'] ?? '');
        $telephone_client = trim($_POST['telephone_client'] ?? '');
        $immatriculation = trim($_POST['immatriculation'] ?? '');
        $date_debut = $_POST['date_debut'] ?? '';
        $date_fin = $_POST['date_fin'] ?? '';
        $prix_jour_centimes = $_POST['prix_jour_centimes'] ?? '';
        $caution_centimes = $_POST['caution_centimes'] ?? '';
        $statut = $_POST['statut'] ?? '';
        $note = trim($_POST['note'] ?? '');
        // Validation référence
        if ($ref === '') {
            $errors['ref'] = 'La référence est obligatoire.';
        }
        // Validation client
        if ($telephone_client === '') {
            $errors['telephone_client'] = 'Veuillez sélectionner un client.';
        }
        // Validation véhicule
        if ($immatriculation === '') {
            $errors['immatriculation'] = 'Veuillez sélectionner un véhicule.';
        }
        // Validation dates
        if ($date_debut === '' || $date_fin === '') {

            $errors['dates'] = 'Les deux dates sont obligatoires.';

        } elseif ($date_fin <= $date_debut) {

            $errors['dates'] = 'La date de fin doit être après la date de début.';
        }
        // Validation prix
        $prix = filter_var($prix_jour_centimes, FILTER_VALIDATE_INT, [
            'options' => [
                'min_range' => 20000,
                'max_range' => 80000
            ]
        ]);
        if ($prix === false) {
            $errors['prix'] = 'Le prix doit être un entier entre 20000 et 80000 centimes.';
        }
        // Validation caution
        $caution = filter_var($caution_centimes, FILTER_VALIDATE_INT, [
            'options' => [
                'min_range' => 0,
                'max_range' => 500000
            ]
        ]);
        if ($caution === false) {
            $errors['caution'] = 'La caution doit être un entier entre 0 et 500000 centimes.';
        }
        // Validation statut
        $statuts = ['en_attente', 'confirmee', 'en_cours', 'terminee', 'annulee'];

        if (!in_array($statut, $statuts, true)) {
            $errors['statut'] = 'Le statut sélectionné est invalide.';
        }
        // Insertion dans la base de données
        if (empty($errors)) {

            try {
                $sql = "INSERT INTO reservation (
                    ref,
                    telephone_client,
                    immatriculation,
                    date_debut,
                    date_fin,
                    prix_jour_centimes,
                    caution_centimes,
                    statut,
                    note
                ) VALUES (
                    :ref,
                    :telephone_client,
                    :immatriculation,
                    :date_debut,
                    :date_fin,
                    :prix_jour_centimes,
                    :caution_centimes,
                    :statut,
                    :note
                )";
                $stmt = $pdo->prepare($sql);
                $stmt->execute([
                    ':ref' => $ref,
                    ':telephone_client' => $telephone_client,
                    ':immatriculation' => $immatriculation,
                    ':date_debut' => $date_debut,
                    ':date_fin' => $date_fin,
                    ':prix_jour_centimes' => $prix,
                    ':caution_centimes' => $caution,
                    ':statut' => $statut,
                    ':note' => $note !== '' ? $note : null
                ]);
                redirect('index.php');
            } catch (PDOException $e) {
                error_log($e->getMessage());

                if ($e->getCode() === '23000') {
                    $errors['general'] = 'Cette réservation existe déjà ou les données sélectionnées sont invalides.';
                } else {
                    $errors['general'] = 'Une erreur est survenue lors de l’enregistrement.';
                }
            }
        }
    }
    if (!empty($errors)) {
        $_SESSION['errorsR'] = $errors;
        redirect('index.php');
    }
    if (isset($_POST['modifier_statut'])) {
        $ref = trim($_POST['ref'] ?? '');
        $statut = $_POST['statut'] ?? '';
        $statuts = [ 'en_attente','confirmee', 'en_cours','terminee', 'annulee'];
        if ($ref === '') {
            $errors['general'] = 'Référence de réservation invalide.';
        } elseif (!in_array($statut, $statuts, true)) {
            $errors['general'] = 'Le statut sélectionné est invalide.';
        }
        if (empty($errors)) {
            try {
                $stmt = $pdo->prepare(" UPDATE reservation SET statut = :statut WHERE ref = :ref ");
                $stmt->execute([
                    ':statut' => $statut,
                    ':ref' => $ref
                ]);
                redirect('index.php');
            } catch (PDOException $e) {
                error_log($e->getMessage());
                $errors['general'] = 'Erreur lors de la modification du statut.';
            }
        }
    }
    return $errors;
}
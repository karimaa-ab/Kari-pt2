<?php
 function handleClientActions(PDO $pdo){

    $errors =[];
    if(isset($_POST['ajouter_client'])){
        $ref_carnet = $_POST['ref_carnet'];
        $ancienne_ref = $_POST['ancienne_ref'] ?? '';

        $nom =trim( $_POST['nom']);
        if(mb_strlen($nom) < 2 || mb_strlen($nom) > 40){
            $errors['nom'] = 'Le nom doit contenir entre 2 et 40 caractères.';
        }
        $prenom = $_POST['prenom'];
        $telephone = trim($_POST['telephone']);
        if(!preg_match('/^06[0-9]{8}$/', $telephone)){
            $errors['telephone'] = 'Le téléphone doit contenir 10 chiffres et commencer par 06.';
        }
        $email = $_POST['email'];
        $ville = $_POST['ville'];
        $date_permis = $_POST['date_permis'];
        $source = $_POST['source'];
        $remarque = $_POST['remarque'];
      if(empty($errors)){
        if($ancienne_ref === ''){
            $sql = "INSERT INTO client (ref_carnet, nom, prenom, telephone, email, ville, date_permis, source, remarque)
                VALUES ( :ref_carnet, :nom, :prenom, :telephone, :email, :ville, :date_permis, :source, :remarque)";
        }else{   
            $sql = "UPDATE client SET ref_carnet = :ref_carnet, nom = :nom, prenom = :prenom, telephone = :telephone, email = :email, ville = :ville, date_permis = :date_permis, source = :source, remarque = :remarque WHERE ref_carnet = :ancienne_ref";
        } 
        try{   
            $stmt = $pdo->prepare($sql);
            $values= [
                ':ref_carnet' => $ref_carnet,
                ':nom' => $nom,
                ':prenom' => $prenom,
                ':telephone' => $telephone,
                ':email' => $email,
                ':ville' => $ville,
                ':date_permis' => $date_permis,
                ':source' => $source,
                ':remarque' => $remarque
            ];
            if($ancienne_ref !== ''){
                $values[':ancienne_ref'] = $ancienne_ref;
            }
            $stmt->execute($values);
            redirect('index.php');
        }catch(PDOException $e){
            error_log($e->getMessage());
            if ($e->getCode() === '23000') {
                $errors['general'] = 'Cette référence ou ce téléphone existe déjà.';
            } else {
                $errors['general'] = 'Une erreur est survenue lors de l’enregistrement du client.';
            }

            $_SESSION['errors'] = $errors;
            redirect('index.php');
        }
      }   
    }
    if (isset($_POST['supprimer_client'])) {
        $ref_suppression = $_POST['ref_suppression'] ?? '';
        try {
            // Récupérer le téléphone du client
            $sql = "SELECT telephone FROM client WHERE ref_carnet = :ref";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([':ref' => $ref_suppression]);
            $telephone = $stmt->fetchColumn();
            if ($telephone === false) {
                $_SESSION['errors'] = ['suppression' => 'Ce client n’existe pas.' ];
            } else {
                // Vérifier les réservations
                $sql = "SELECT COUNT(*) FROM reservation WHERE telephone_client = :telephone";
                $stmt = $pdo->prepare($sql);
                $stmt->execute([':telephone' => $telephone]);
                $nombreReservations = $stmt->fetchColumn();
                if ($nombreReservations > 0) {
                    $_SESSION['errors'] = ['suppression' => 'Impossible de supprimer ce client car il possède des réservations.'];
                } else {
                    $sql = "DELETE FROM client WHERE ref_carnet = :ref";
                    $stmt = $pdo->prepare($sql);
                    $stmt->execute([':ref' => $ref_suppression]);
                }
            }
        } catch (PDOException $e) {
            error_log($e->getMessage());

            $_SESSION['errors'] = ['suppression' => 'Une erreur est survenue lors de la suppression du client.' ];
        }
        redirect('index.php');
    }
    return $errors;
 }  
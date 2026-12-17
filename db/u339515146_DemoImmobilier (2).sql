-- phpMyAdmin SQL Dump
-- version 5.2.2
-- https://www.phpmyadmin.net/
--
-- Hôte : 127.0.0.1
-- Généré le : jeu. 17 déc. 2026 à 09:29
-- Version du serveur : 12.3.4-MariaDB-log
-- Version de PHP : 7.2.34

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Base de données : `u339515146_DemoImmobilier`
--

-- --------------------------------------------------------

--
-- Structure de la table `achat_bien`
--

CREATE TABLE `achat_bien` (
  `achat_id` varchar(100) NOT NULL,
  `nom_prenom` varchar(100) DEFAULT NULL,
  `telephone` varchar(100) DEFAULT NULL,
  `type_bien` varchar(100) DEFAULT NULL,
  `adresse` longtext DEFAULT NULL,
  `description` varchar(100) DEFAULT NULL,
  `photo` varchar(100) DEFAULT NULL,
  `etat` varchar(100) DEFAULT NULL,
  `date` datetime DEFAULT NULL,
  `prix` varchar(100) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

-- --------------------------------------------------------

--
-- Structure de la table `action_locataire`
--

CREATE TABLE `action_locataire` (
  `id` int(11) NOT NULL,
  `locataire` varchar(100) NOT NULL,
  `titre_action` varchar(100) NOT NULL,
  `description` text NOT NULL,
  `matricule` varchar(100) NOT NULL,
  `date` date NOT NULL,
  `heure` time NOT NULL,
  `mandat` varchar(100) NOT NULL,
  `date_action` date NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

-- --------------------------------------------------------

--
-- Structure de la table `action_mandant`
--

CREATE TABLE `action_mandant` (
  `id` varchar(100) NOT NULL,
  `mandant` varchar(100) DEFAULT NULL,
  `titre` varchar(100) DEFAULT NULL,
  `description` longtext DEFAULT NULL,
  `date_action` date NOT NULL,
  `matricule` varchar(100) DEFAULT NULL,
  `date_heure` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

-- --------------------------------------------------------

--
-- Structure de la table `album`
--

CREATE TABLE `album` (
  `id` varchar(100) NOT NULL,
  `titre` varchar(500) NOT NULL,
  `photo` longblob NOT NULL,
  `type_photo` varchar(500) NOT NULL,
  `matricule` varchar(500) NOT NULL,
  `etat` varchar(500) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

-- --------------------------------------------------------

--
-- Structure de la table `alerte`
--

CREATE TABLE `alerte` (
  `alerte_id` varchar(100) NOT NULL,
  `message` longtext DEFAULT NULL,
  `reponse` longtext DEFAULT NULL,
  `saisir_par` varchar(100) DEFAULT NULL,
  `date_heure` datetime DEFAULT NULL,
  `etat_lieu` varchar(100) DEFAULT NULL,
  `rapport_virement` varchar(100) DEFAULT NULL,
  `etat` varchar(100) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

-- --------------------------------------------------------

--
-- Structure de la table `alerte_amenagement_affichage`
--

CREATE TABLE `alerte_amenagement_affichage` (
  `matricule` varchar(100) NOT NULL,
  `derniere_date` date NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci;

-- --------------------------------------------------------

--
-- Structure de la table `amenagement`
--

CREATE TABLE `amenagement` (
  `id` varchar(100) NOT NULL,
  `mandat` varchar(100) DEFAULT NULL,
  `local` varchar(100) DEFAULT NULL,
  `date` date DEFAULT NULL,
  `saisir_par` varchar(100) DEFAULT NULL,
  `etat` varchar(100) DEFAULT NULL,
  `executer_par` varchar(100) DEFAULT NULL,
  `commentaire_execution` longtext DEFAULT NULL,
  `date_execution` date DEFAULT NULL,
  `etat_lieu` varchar(100) DEFAULT NULL,
  `facture` varchar(100) DEFAULT NULL,
  `cible` varchar(100) DEFAULT NULL,
  `mandant` varchar(100) DEFAULT NULL,
  `locataire` varchar(100) DEFAULT NULL,
  `cloturer_par` varchar(100) DEFAULT NULL,
  `commentaire_cloture` longtext DEFAULT NULL,
  `date_cloture` date DEFAULT NULL,
  `preuve_cloture` varchar(100) DEFAULT NULL,
  `rejeter_par` varchar(100) DEFAULT NULL,
  `motif_rejet` longtext DEFAULT NULL,
  `date_rejet` date DEFAULT NULL,
  `boucler_par` varchar(100) DEFAULT NULL,
  `commentaire_bouclage` longtext DEFAULT NULL,
  `date_bouclage` datetime DEFAULT NULL,
  `annuler_par` varchar(100) DEFAULT NULL,
  `motif_annulation` longtext DEFAULT NULL,
  `date_annulation` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

-- --------------------------------------------------------

--
-- Structure de la table `amg_ouvrier`
--

CREATE TABLE `amg_ouvrier` (
  `id` int(11) NOT NULL,
  `nom_prenom` varchar(150) NOT NULL,
  `telephone` varchar(30) NOT NULL,
  `specialite` varchar(150) DEFAULT NULL,
  `code_hash` char(64) DEFAULT NULL,
  `etat` varchar(20) NOT NULL DEFAULT 'En attente',
  `date_demande` datetime NOT NULL,
  `date_activation` datetime DEFAULT NULL,
  `active_par` varchar(100) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci;

-- --------------------------------------------------------

--
-- Structure de la table `amg_prise_en_main`
--

CREATE TABLE `amg_prise_en_main` (
  `id` varchar(40) NOT NULL,
  `local` varchar(200) NOT NULL,
  `local_actif` varchar(200) DEFAULT NULL,
  `mandat` varchar(200) NOT NULL,
  `ouvrier_id` int(11) NOT NULL,
  `message` text DEFAULT NULL,
  `devis_montant` decimal(12,0) DEFAULT NULL,
  `devis_delai` varchar(60) DEFAULT NULL,
  `devis_details` text DEFAULT NULL,
  `devis_fichier` varchar(120) DEFAULT NULL,
  `etat` varchar(20) NOT NULL DEFAULT 'En attente',
  `commentaire_decision` text DEFAULT NULL,
  `decide_par` varchar(150) DEFAULT NULL,
  `date_decision` datetime DEFAULT NULL,
  `date_saisie` datetime NOT NULL,
  `amenagement_id` varchar(100) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci;

-- --------------------------------------------------------

--
-- Structure de la table `amg_question`
--

CREATE TABLE `amg_question` (
  `id` int(11) NOT NULL,
  `local` varchar(200) NOT NULL,
  `ouvrier_id` int(11) NOT NULL,
  `question` text NOT NULL,
  `reponse` text DEFAULT NULL,
  `repondu_par` varchar(150) DEFAULT NULL,
  `date_question` datetime NOT NULL,
  `date_reponse` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci;

-- --------------------------------------------------------

--
-- Structure de la table `amg_tentative`
--

CREATE TABLE `amg_tentative` (
  `id` int(11) NOT NULL,
  `ip` varchar(45) NOT NULL,
  `type` varchar(10) NOT NULL,
  `date_heure` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci;

-- --------------------------------------------------------

--
-- Structure de la table `annonce`
--

CREATE TABLE `annonce` (
  `annonce_id` varchar(100) NOT NULL,
  `titre` varchar(100) DEFAULT NULL,
  `description` longtext DEFAULT NULL,
  `date` date DEFAULT NULL,
  `heure` time DEFAULT NULL,
  `agent` longtext DEFAULT NULL CHECK (json_valid(`agent`)),
  `reponse` longtext DEFAULT NULL CHECK (json_valid(`reponse`)),
  `etat` varchar(100) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

-- --------------------------------------------------------

--
-- Structure de la table `annuler_paiement`
--

CREATE TABLE `annuler_paiement` (
  `id` varchar(100) NOT NULL,
  `paiement` varchar(100) DEFAULT NULL,
  `loyer` varchar(100) DEFAULT NULL,
  `annuler_par` varchar(100) DEFAULT NULL,
  `date_heure` datetime DEFAULT NULL,
  `motif_annulation` longtext DEFAULT NULL,
  `caisse` varchar(100) DEFAULT NULL,
  `service` varchar(100) DEFAULT NULL,
  `etat` varchar(100) DEFAULT NULL,
  `valider_par` varchar(100) DEFAULT NULL,
  `commentaire_validation` longtext DEFAULT NULL,
  `date_validation` varchar(100) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

-- --------------------------------------------------------

--
-- Structure de la table `archivage`
--

CREATE TABLE `archivage` (
  `archivage_id` varchar(100) NOT NULL,
  `mandant` varchar(100) DEFAULT NULL,
  `mandat` varchar(100) DEFAULT NULL,
  `titre` varchar(100) DEFAULT NULL,
  `description` longtext DEFAULT NULL,
  `document` varchar(100) DEFAULT NULL,
  `date` date DEFAULT NULL,
  `saisir_par` varchar(100) DEFAULT NULL,
  `etat` varchar(100) DEFAULT NULL,
  `accuse_reception` varchar(100) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

-- --------------------------------------------------------

--
-- Structure de la table `article`
--

CREATE TABLE `article` (
  `reference` varchar(100) NOT NULL,
  `type_article` varchar(100) DEFAULT NULL,
  `designation` varchar(200) DEFAULT NULL,
  `prix_achat` varchar(100) DEFAULT NULL,
  `unite` varchar(100) DEFAULT NULL,
  `detail` longtext DEFAULT NULL,
  `etat` varchar(100) DEFAULT NULL,
  `saisir_par` varchar(100) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

-- --------------------------------------------------------

--
-- Structure de la table `article_fournisseur`
--

CREATE TABLE `article_fournisseur` (
  `ref_article_fournisseur` varchar(100) NOT NULL,
  `reference_article` varchar(100) DEFAULT NULL,
  `prix_achat` varchar(100) DEFAULT NULL,
  `prix_vente` varchar(100) DEFAULT NULL,
  `qualite` varchar(100) DEFAULT NULL,
  `fournisseur` varchar(100) DEFAULT NULL,
  `detail` longtext DEFAULT NULL,
  `etat` varchar(100) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

-- --------------------------------------------------------

--
-- Structure de la table `autorisation`
--

CREATE TABLE `autorisation` (
  `autorisation_id` varchar(100) NOT NULL,
  `type_contrat` varchar(100) NOT NULL,
  `cible` varchar(100) NOT NULL,
  `contrat` varchar(100) DEFAULT NULL,
  `date_heure` datetime NOT NULL,
  `nombre_edition` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

-- --------------------------------------------------------

--
-- Structure de la table `avancement_amenagement`
--

CREATE TABLE `avancement_amenagement` (
  `id` varchar(100) NOT NULL,
  `amenagement` varchar(100) DEFAULT NULL,
  `rapport` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`rapport`)),
  `taux_avancement` varchar(100) DEFAULT NULL,
  `date` date DEFAULT NULL,
  `heure` time DEFAULT NULL,
  `saisir_par` varchar(100) DEFAULT NULL,
  `mandat` varchar(100) DEFAULT NULL,
  `local` varchar(100) DEFAULT NULL,
  `etat` varchar(100) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

-- --------------------------------------------------------

--
-- Structure de la table `bien_a_vendre`
--

CREATE TABLE `bien_a_vendre` (
  `id` varchar(100) NOT NULL,
  `mandant` varchar(100) DEFAULT NULL,
  `type_bien` varchar(100) DEFAULT NULL,
  `mandat` varchar(100) DEFAULT NULL,
  `description` longtext DEFAULT NULL,
  `prix_1` varchar(100) DEFAULT NULL,
  `prix_2` varchar(100) DEFAULT NULL,
  `latitude` varchar(100) DEFAULT NULL,
  `longitude` varchar(100) DEFAULT NULL,
  `photo` varchar(100) DEFAULT NULL,
  `video` varchar(100) DEFAULT NULL,
  `date_heure` datetime DEFAULT NULL,
  `saisir_par` varchar(100) DEFAULT NULL,
  `etat` varchar(100) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

-- --------------------------------------------------------

--
-- Structure de la table `bilan_mandat`
--

CREATE TABLE `bilan_mandat` (
  `id` varchar(50) NOT NULL,
  `observation` longtext DEFAULT NULL,
  `mandant` varchar(100) DEFAULT NULL,
  `mandat` varchar(100) DEFAULT NULL,
  `mois` varchar(100) DEFAULT NULL,
  `annee` varchar(100) DEFAULT NULL,
  `saisir_par` varchar(50) DEFAULT NULL,
  `date_saisie` datetime DEFAULT current_timestamp(),
  `date_modification` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci;

-- --------------------------------------------------------

--
-- Structure de la table `caisse`
--

CREATE TABLE `caisse` (
  `code` varchar(100) NOT NULL,
  `libelle` varchar(255) NOT NULL,
  `solde` varchar(250) NOT NULL,
  `etat` varchar(300) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

-- --------------------------------------------------------

--
-- Structure de la table `caisse_disponible`
--

CREATE TABLE `caisse_disponible` (
  `id_caisse` varchar(100) NOT NULL,
  `libelle` varchar(100) DEFAULT NULL,
  `solde_caisse` varchar(100) DEFAULT NULL,
  `plafond_max` varchar(100) DEFAULT NULL,
  `etat_caisse` varchar(100) DEFAULT NULL,
  `user_id` varchar(100) DEFAULT NULL,
  `mode_reglement` varchar(100) DEFAULT NULL,
  `frais` varchar(100) DEFAULT NULL,
  `solde_reserve` varchar(100) DEFAULT NULL,
  `solde_justifier` varchar(100) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

-- --------------------------------------------------------

--
-- Structure de la table `caisse_gestionnaire`
--

CREATE TABLE `caisse_gestionnaire` (
  `id` int(11) NOT NULL,
  `code` varchar(100) NOT NULL,
  `agent` varchar(100) NOT NULL,
  `matricule` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

-- --------------------------------------------------------

--
-- Structure de la table `candidature`
--

CREATE TABLE `candidature` (
  `candidature_id` varchar(100) NOT NULL,
  `nom` varchar(100) DEFAULT NULL,
  `prenom` varchar(100) DEFAULT NULL,
  `telephone` varchar(100) DEFAULT NULL,
  `email` varchar(100) DEFAULT NULL,
  `offre_emploi` varchar(100) DEFAULT NULL,
  `description` longtext DEFAULT NULL,
  `photo` longblob DEFAULT NULL,
  `type_photo` varchar(100) DEFAULT NULL,
  `date_candidature` datetime DEFAULT NULL,
  `statut` varchar(100) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

-- --------------------------------------------------------

--
-- Structure de la table `categorie`
--

CREATE TABLE `categorie` (
  `code` varchar(100) NOT NULL,
  `intitule` varchar(200) NOT NULL,
  `type` varchar(100) NOT NULL,
  `details` varchar(200) NOT NULL,
  `etat` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

-- --------------------------------------------------------

--
-- Structure de la table `categorie_mandant`
--

CREATE TABLE `categorie_mandant` (
  `id` varchar(100) NOT NULL,
  `categorie` varchar(100) DEFAULT NULL,
  `mandant` varchar(100) DEFAULT NULL,
  `etat` varchar(100) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

-- --------------------------------------------------------

--
-- Structure de la table `caution`
--

CREATE TABLE `caution` (
  `code` varchar(100) NOT NULL,
  `libelle` varchar(255) NOT NULL,
  `solde` varchar(250) NOT NULL,
  `etat` varchar(300) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

-- --------------------------------------------------------

--
-- Structure de la table `caution_locataire`
--

CREATE TABLE `caution_locataire` (
  `code` varchar(100) NOT NULL,
  `locataire` varchar(200) NOT NULL,
  `local` varchar(200) NOT NULL,
  `contrat` varchar(200) NOT NULL,
  `solde` varchar(200) NOT NULL,
  `gestion` varchar(200) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

-- --------------------------------------------------------

--
-- Structure de la table `charge_fixe`
--

CREATE TABLE `charge_fixe` (
  `charge_fixe_id` varchar(100) NOT NULL,
  `intitule` varchar(100) NOT NULL,
  `montant` varchar(100) NOT NULL,
  `mandat` varchar(100) NOT NULL,
  `description` longtext DEFAULT NULL,
  `etat` varchar(100) NOT NULL,
  `date_heure` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

-- --------------------------------------------------------

--
-- Structure de la table `charge_fixe_locataire`
--

CREATE TABLE `charge_fixe_locataire` (
  `id` varchar(100) NOT NULL,
  `mandat` varchar(100) DEFAULT NULL,
  `locataire` varchar(100) DEFAULT NULL,
  `contrat` varchar(100) DEFAULT NULL,
  `titre` varchar(100) DEFAULT NULL,
  `description` longtext DEFAULT NULL,
  `montant` varchar(100) DEFAULT NULL,
  `date` date DEFAULT NULL,
  `saisir_par` varchar(100) DEFAULT NULL,
  `etat` varchar(100) DEFAULT NULL,
  `date_debut` date DEFAULT NULL,
  `date_fin` date DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

-- --------------------------------------------------------

--
-- Structure de la table `charge_locataire`
--

CREATE TABLE `charge_locataire` (
  `id_charge` varchar(100) NOT NULL,
  `intitule` varchar(300) NOT NULL,
  `montant` varchar(300) NOT NULL,
  `type` varchar(300) NOT NULL,
  `locataire` varchar(300) NOT NULL,
  `local` varchar(300) NOT NULL,
  `periode` varchar(200) NOT NULL,
  `cible` varchar(200) NOT NULL,
  `details` text NOT NULL,
  `etat` varchar(300) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

-- --------------------------------------------------------

--
-- Structure de la table `charge_mandant`
--

CREATE TABLE `charge_mandant` (
  `id_charge` varchar(100) NOT NULL,
  `intitule` varchar(300) NOT NULL,
  `montant` varchar(300) NOT NULL,
  `type` varchar(300) NOT NULL,
  `mandant` varchar(300) NOT NULL,
  `mandat` varchar(300) NOT NULL,
  `periode` varchar(200) NOT NULL,
  `cible` varchar(200) NOT NULL,
  `details` text NOT NULL,
  `etat` varchar(300) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

-- --------------------------------------------------------

--
-- Structure de la table `commande`
--

CREATE TABLE `commande` (
  `id_commande` varchar(100) NOT NULL,
  `type_local` varchar(100) NOT NULL,
  `loyer_max` varchar(100) NOT NULL,
  `lieu` varchar(100) NOT NULL,
  `contact` varchar(100) NOT NULL,
  `nom_prenom` varchar(100) NOT NULL,
  `fonction` varchar(100) NOT NULL,
  `saisie_par` varchar(100) NOT NULL,
  `date_commande` date NOT NULL,
  `delai` varchar(100) NOT NULL,
  `motif` varchar(500) NOT NULL,
  `etat` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

-- --------------------------------------------------------

--
-- Structure de la table `conditions`
--

CREATE TABLE `conditions` (
  `id_condition` int(11) NOT NULL,
  `mois_caution` int(11) DEFAULT NULL,
  `mois_avance` int(11) DEFAULT NULL,
  `mois_frais_agence` int(11) DEFAULT NULL,
  `etat` varchar(100) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

-- --------------------------------------------------------

--
-- Structure de la table `condition_mandat`
--

CREATE TABLE `condition_mandat` (
  `id` int(11) NOT NULL,
  `mandat` varchar(100) DEFAULT NULL,
  `local` varchar(100) DEFAULT NULL,
  `conditions` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

-- --------------------------------------------------------

--
-- Structure de la table `contacter`
--

CREATE TABLE `contacter` (
  `contact_id` varchar(100) NOT NULL,
  `nom_prenom` varchar(100) DEFAULT NULL,
  `telephone` varchar(100) DEFAULT NULL,
  `adresse` varchar(100) DEFAULT NULL,
  `email` varchar(100) DEFAULT NULL,
  `message` text DEFAULT NULL,
  `etat` varchar(100) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

-- --------------------------------------------------------

--
-- Structure de la table `contact_pro`
--

CREATE TABLE `contact_pro` (
  `id_contact` varchar(220) NOT NULL,
  `locataire` varchar(220) NOT NULL,
  `agent` varchar(220) NOT NULL,
  `motif` varchar(100) NOT NULL,
  `contact` varchar(220) NOT NULL,
  `expediteur` varchar(300) NOT NULL,
  `destinataire` varchar(200) NOT NULL,
  `etat` varchar(200) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

-- --------------------------------------------------------

--
-- Structure de la table `contrat`
--

CREATE TABLE `contrat` (
  `numero` varchar(200) NOT NULL,
  `locataire` varchar(500) NOT NULL,
  `local` varchar(300) NOT NULL,
  `modele` varchar(300) NOT NULL,
  `date_entree` date NOT NULL,
  `date_sortie` date NOT NULL,
  `duree` varchar(100) NOT NULL,
  `motif_sortie` varchar(500) NOT NULL,
  `loyer_nu` varchar(100) NOT NULL,
  `periodicite_loyer` varchar(100) NOT NULL,
  `depot_garantie` varchar(100) NOT NULL,
  `date_versement_garantie` date NOT NULL,
  `mode_versement_garantie` varchar(100) NOT NULL,
  `numero_reglement_garantie` varchar(100) NOT NULL,
  `conservation_depot_garantie` varchar(500) NOT NULL,
  `penalite` varchar(300) NOT NULL,
  `delai_paiement` varchar(300) NOT NULL,
  `echeance_bail` date NOT NULL,
  `honoraire_gestion` varchar(100) NOT NULL,
  `details` text NOT NULL,
  `etat` varchar(100) NOT NULL,
  `creance_mandant` varchar(100) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

-- --------------------------------------------------------

--
-- Structure de la table `coordonnee`
--

CREATE TABLE `coordonnee` (
  `coordonee_id` int(11) NOT NULL,
  `numero` varchar(100) NOT NULL,
  `latitude` varchar(100) NOT NULL,
  `longitude` varchar(100) NOT NULL,
  `statut` varchar(100) NOT NULL,
  `saisir_par` varchar(100) DEFAULT NULL,
  `date` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

-- --------------------------------------------------------

--
-- Structure de la table `critere_evaluation`
--

CREATE TABLE `critere_evaluation` (
  `critere_id` int(11) NOT NULL,
  `libelle` varchar(100) NOT NULL,
  `note_max` varchar(100) NOT NULL,
  `etat_critere` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

-- --------------------------------------------------------

--
-- Structure de la table `critere_mandat`
--

CREATE TABLE `critere_mandat` (
  `id` int(11) NOT NULL,
  `numero` varchar(100) NOT NULL,
  `critere_id` varchar(100) NOT NULL,
  `note_obtenue` varchar(100) NOT NULL,
  `etat` varchar(100) NOT NULL,
  `matricule` varchar(100) NOT NULL,
  `motif` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

-- --------------------------------------------------------

--
-- Structure de la table `demande_caution`
--

CREATE TABLE `demande_caution` (
  `id` varchar(100) NOT NULL,
  `mandat` varchar(100) DEFAULT NULL,
  `locataire` varchar(100) DEFAULT NULL,
  `contrat` varchar(100) DEFAULT NULL,
  `local` varchar(100) DEFAULT NULL,
  `montant` varchar(100) DEFAULT NULL,
  `commentaire` longtext DEFAULT NULL,
  `preuve_demande` varchar(100) DEFAULT NULL,
  `date` date DEFAULT NULL,
  `heure` time DEFAULT NULL,
  `demander_par` varchar(100) DEFAULT NULL,
  `etat` varchar(100) DEFAULT NULL,
  `valider_par` varchar(100) DEFAULT NULL,
  `commentaire_validation` longtext DEFAULT NULL,
  `libelle_compte` varchar(100) DEFAULT NULL,
  `numero_compte` varchar(100) DEFAULT NULL,
  `date_validation` datetime DEFAULT NULL,
  `rejeter_par` varchar(100) DEFAULT NULL,
  `motif_rejet` longtext DEFAULT NULL,
  `date_rejet` datetime DEFAULT NULL,
  `decaisser_par` varchar(100) DEFAULT NULL,
  `preuve_decaissement` varchar(100) DEFAULT NULL,
  `date_decaissement` datetime DEFAULT NULL,
  `cloturer_par` varchar(100) DEFAULT NULL,
  `commentaire_cloture` longtext DEFAULT NULL,
  `borderaux_caution` varchar(100) DEFAULT NULL,
  `date_cloture` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

-- --------------------------------------------------------

--
-- Structure de la table `demande_emplois`
--

CREATE TABLE `demande_emplois` (
  `id` varchar(100) NOT NULL,
  `nom` varchar(100) DEFAULT NULL,
  `prenom` varchar(100) DEFAULT NULL,
  `telephone` varchar(100) DEFAULT NULL,
  `email` varchar(100) DEFAULT NULL,
  `poste` varchar(100) DEFAULT NULL,
  `message` text DEFAULT NULL,
  `cv_path` varchar(255) DEFAULT NULL,
  `cv_original_name` varchar(255) DEFAULT NULL,
  `lettre_motivation` varchar(100) DEFAULT NULL,
  `lettre_motivation_name` varchar(100) DEFAULT NULL,
  `date` date DEFAULT NULL,
  `heure` time DEFAULT NULL,
  `etat` varchar(100) DEFAULT NULL,
  `motif_validation` longtext DEFAULT NULL,
  `date_validation` datetime DEFAULT NULL,
  `motif_rejet` longtext DEFAULT NULL,
  `date_rejet` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

-- --------------------------------------------------------

--
-- Structure de la table `document_exiger`
--

CREATE TABLE `document_exiger` (
  `id_doc` int(11) NOT NULL,
  `reservation_client` varchar(100) DEFAULT NULL,
  `libelle` longtext DEFAULT NULL CHECK (json_valid(`libelle`)),
  `etat` varchar(100) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

-- --------------------------------------------------------

--
-- Structure de la table `doucument_fournir`
--

CREATE TABLE `doucument_fournir` (
  `id_doc_fournie` int(11) NOT NULL,
  `reservation_client` varchar(100) DEFAULT NULL,
  `libelle` varchar(100) DEFAULT NULL,
  `document` longblob DEFAULT NULL,
  `type_document` varchar(100) DEFAULT NULL,
  `etat` varchar(100) DEFAULT NULL,
  `date_ajout` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

-- --------------------------------------------------------

--
-- Structure de la table `etat`
--

CREATE TABLE `etat` (
  `id_etat` varchar(100) NOT NULL,
  `titre` varchar(300) NOT NULL,
  `date` date NOT NULL,
  `details` text NOT NULL,
  `local` varchar(300) NOT NULL,
  `locataire` varchar(300) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

-- --------------------------------------------------------

--
-- Structure de la table `etat_lieu_libelle`
--

CREATE TABLE `etat_lieu_libelle` (
  `id` varchar(100) NOT NULL,
  `type_lieu_id` varchar(100) NOT NULL,
  `objets` longtext DEFAULT NULL CHECK (json_valid(`objets`)),
  `local` varchar(100) NOT NULL,
  `type_etat` varchar(100) NOT NULL,
  `matricule` varchar(100) NOT NULL,
  `mandat` varchar(100) NOT NULL,
  `locataire` varchar(100) NOT NULL,
  `date` date NOT NULL,
  `heure` time NOT NULL,
  `agent_executant` varchar(100) DEFAULT NULL,
  `conclusion` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

-- --------------------------------------------------------

--
-- Structure de la table `etat_lieu_libelle_backup`
--

CREATE TABLE `etat_lieu_libelle_backup` (
  `id` varchar(100) NOT NULL,
  `objets` longtext DEFAULT NULL,
  `description` varchar(100) NOT NULL,
  `etat` varchar(100) NOT NULL,
  `observation` varchar(100) NOT NULL,
  `type_lieu_id` varchar(100) NOT NULL,
  `libelle_type_lieu_id` varchar(100) NOT NULL,
  `local` varchar(100) NOT NULL,
  `type_etat` varchar(100) NOT NULL,
  `matricule` varchar(100) NOT NULL,
  `mandat` varchar(100) NOT NULL,
  `locataire` varchar(100) NOT NULL,
  `date` date NOT NULL,
  `heure` time NOT NULL,
  `agent_executant` varchar(100) DEFAULT NULL,
  `conclusion` varchar(100) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

-- --------------------------------------------------------

--
-- Structure de la table `facturations`
--

CREATE TABLE `facturations` (
  `numero_facture` varchar(100) NOT NULL,
  `ref` varchar(100) NOT NULL,
  `objet` longtext DEFAULT NULL,
  `revenu` varchar(100) DEFAULT NULL,
  `TVA` varchar(100) NOT NULL,
  `remise` varchar(100) NOT NULL,
  `montant_HT` varchar(100) NOT NULL,
  `montant_TTC` varchar(100) NOT NULL,
  `autre_taxe` varchar(100) NOT NULL,
  `mode_paiement` varchar(100) NOT NULL,
  `nom_client` varchar(100) NOT NULL,
  `adresse_client` varchar(100) NOT NULL,
  `contact_client` varchar(100) DEFAULT NULL,
  `NCC_client` varchar(100) NOT NULL,
  `regime_client` varchar(100) NOT NULL,
  `etat_facture` varchar(100) NOT NULL,
  `date_heure` datetime NOT NULL,
  `agence` varchar(100) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

-- --------------------------------------------------------

--
-- Structure de la table `facturations_old`
--

CREATE TABLE `facturations_old` (
  `numero_facture` varchar(100) NOT NULL,
  `ref` varchar(100) NOT NULL,
  `designation` text NOT NULL,
  `prix_unitaire` varchar(100) NOT NULL,
  `quantite` decimal(10,0) NOT NULL,
  `unite` varchar(100) NOT NULL,
  `prix_achat` varchar(100) DEFAULT NULL,
  `revenu` varchar(100) DEFAULT NULL,
  `TVA` varchar(100) NOT NULL,
  `remise` varchar(100) NOT NULL,
  `montant_HT` varchar(100) NOT NULL,
  `montant_TTC` varchar(100) NOT NULL,
  `autre_taxe` varchar(100) NOT NULL,
  `mode_paiement` varchar(100) NOT NULL,
  `nom_client` varchar(100) NOT NULL,
  `adresse_client` varchar(100) NOT NULL,
  `contact_client` varchar(100) DEFAULT NULL,
  `NCC_client` varchar(100) NOT NULL,
  `regime_client` varchar(100) NOT NULL,
  `etat_facture` varchar(100) NOT NULL,
  `date_heure` datetime NOT NULL,
  `agence` varchar(100) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

-- --------------------------------------------------------

--
-- Structure de la table `facture`
--

CREATE TABLE `facture` (
  `numero` varchar(100) NOT NULL,
  `libelle` varchar(100) NOT NULL,
  `date` varchar(10) NOT NULL,
  `client` varchar(100) NOT NULL,
  `adresse` varchar(100) NOT NULL,
  `montant_ht` varchar(100) NOT NULL,
  `taux_taxe` varchar(100) NOT NULL,
  `montant_ttc` varchar(100) NOT NULL,
  `etat` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

-- --------------------------------------------------------

--
-- Structure de la table `facture_agent`
--

CREATE TABLE `facture_agent` (
  `numero_facture` varchar(100) NOT NULL,
  `ref` varchar(100) DEFAULT NULL,
  `objet` longtext DEFAULT NULL CHECK (json_valid(`objet`)),
  `revenu` varchar(100) DEFAULT NULL,
  `TVA` varchar(100) DEFAULT NULL,
  `remise` varchar(100) DEFAULT NULL,
  `montant_HT` varchar(100) DEFAULT NULL,
  `montant_TTC` varchar(100) DEFAULT NULL,
  `autre_taxe` varchar(100) DEFAULT NULL,
  `agence` varchar(100) DEFAULT NULL,
  `mandat` varchar(100) DEFAULT NULL,
  `cible` varchar(100) DEFAULT NULL,
  `etat_facture` varchar(100) DEFAULT NULL,
  `date_heure` datetime DEFAULT NULL,
  `user_id` varchar(100) DEFAULT NULL,
  `verifier` varchar(3) NOT NULL DEFAULT 'non'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

-- --------------------------------------------------------

--
-- Structure de la table `fin_bail`
--

CREATE TABLE `fin_bail` (
  `id` varchar(100) NOT NULL,
  `numero_ordre` varchar(100) DEFAULT NULL,
  `mandat` varchar(100) DEFAULT NULL,
  `contrat` varchar(100) DEFAULT NULL,
  `locataire` varchar(100) DEFAULT NULL,
  `local` varchar(100) DEFAULT NULL,
  `motf_depart` longtext DEFAULT NULL,
  `date_depart` date DEFAULT NULL,
  `date_preavis` date DEFAULT NULL,
  `date_etat_lieu` date DEFAULT NULL,
  `heure_etat_lieu` time DEFAULT NULL,
  `editer_par` varchar(100) DEFAULT NULL,
  `etat` varchar(100) DEFAULT NULL,
  `date_edition` date DEFAULT NULL,
  `executer_par` varchar(100) DEFAULT NULL,
  `commentaire_execution` longtext DEFAULT NULL,
  `preuve_execution` varchar(100) DEFAULT NULL,
  `preuve_execution2` varchar(100) DEFAULT NULL,
  `preuve_execution3` varchar(100) DEFAULT NULL,
  `rejeter_par` varchar(100) DEFAULT NULL,
  `motif_rejet` longtext DEFAULT NULL,
  `date_rejete` date DEFAULT NULL,
  `cloturer_par` varchar(100) DEFAULT NULL,
  `commentaire_cloture` longtext DEFAULT NULL,
  `date_cloture` date DEFAULT NULL,
  `annuler_par` varchar(100) DEFAULT NULL,
  `date_annulation` datetime DEFAULT NULL,
  `motif_annulation` longtext DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

-- --------------------------------------------------------

--
-- Structure de la table `fonction_recensee`
--

CREATE TABLE `fonction_recensee` (
  `id` int(11) NOT NULL,
  `libelle` varchar(100) NOT NULL,
  `date_creation` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

-- --------------------------------------------------------

--
-- Structure de la table `fournisseurs`
--

CREATE TABLE `fournisseurs` (
  `fournisseur_id` varchar(100) NOT NULL,
  `nom_prenom` varchar(100) DEFAULT NULL,
  `nom_entreprise` varchar(100) DEFAULT NULL,
  `prestation` varchar(100) DEFAULT NULL,
  `telephone` varchar(100) DEFAULT NULL,
  `ville` varchar(100) DEFAULT NULL,
  `adresse` varchar(100) DEFAULT NULL,
  `etat` varchar(100) DEFAULT NULL,
  `date_creation` date DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

-- --------------------------------------------------------

--
-- Structure de la table `frais`
--

CREATE TABLE `frais` (
  `code` varchar(100) NOT NULL,
  `frais_total` varchar(200) NOT NULL,
  `frais_commission` varchar(200) NOT NULL,
  `frais_reserve` varchar(200) NOT NULL,
  `mandat` varchar(200) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

-- --------------------------------------------------------

--
-- Structure de la table `gestion_adhesion`
--

CREATE TABLE `gestion_adhesion` (
  `code` varchar(200) NOT NULL,
  `contrat` varchar(200) NOT NULL,
  `partenaire` varchar(200) NOT NULL,
  `frais_adhesion` varchar(200) NOT NULL,
  `frais_agence` varchar(200) NOT NULL,
  `frais_partenaire` varchar(200) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

-- --------------------------------------------------------

--
-- Structure de la table `historique`
--

CREATE TABLE `historique` (
  `id` int(11) NOT NULL,
  `reference` varchar(200) NOT NULL,
  `user` varchar(200) NOT NULL,
  `objet` varchar(200) NOT NULL,
  `date` date NOT NULL,
  `heure` time NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

-- --------------------------------------------------------

--
-- Structure de la table `historique-contentieux`
--

CREATE TABLE `historique-contentieux` (
  `id` varchar(100) NOT NULL,
  `service_contentieux` varchar(100) DEFAULT NULL,
  `rapport` longtext DEFAULT NULL,
  `taux_avancement` varchar(100) DEFAULT NULL,
  `date_heure` datetime DEFAULT NULL,
  `saisir_par` varchar(100) DEFAULT NULL,
  `etat` varchar(100) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

-- --------------------------------------------------------

--
-- Structure de la table `historique_contrat`
--

CREATE TABLE `historique_contrat` (
  `id` varchar(100) NOT NULL,
  `contrat` varchar(100) DEFAULT NULL,
  `montant_charge` varchar(100) DEFAULT NULL,
  `nombre_mois_avance` varchar(100) DEFAULT NULL,
  `nombre_annee_revision` varchar(100) DEFAULT NULL,
  `delai_preavis` varchar(100) DEFAULT NULL,
  `duree_preavis` varchar(100) DEFAULT NULL,
  `date_edition` date DEFAULT NULL,
  `heure_edition` time DEFAULT NULL,
  `editer_par` varchar(100) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

-- --------------------------------------------------------

--
-- Structure de la table `historique_evaluation`
--

CREATE TABLE `historique_evaluation` (
  `id` int(11) NOT NULL,
  `critere_id` int(11) NOT NULL,
  `note_retiter` decimal(10,2) DEFAULT NULL,
  `note_ajouter` decimal(10,2) DEFAULT NULL,
  `nouveau_motif` text DEFAULT NULL,
  `utilisateur_matricule` varchar(50) NOT NULL,
  `date_evaluation` date NOT NULL,
  `prochaine_date_evaluation` date NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

-- --------------------------------------------------------

--
-- Structure de la table `historique_mise_demeure`
--

CREATE TABLE `historique_mise_demeure` (
  `id` varchar(100) NOT NULL,
  `mandat` varchar(100) DEFAULT NULL,
  `contrat` varchar(100) DEFAULT NULL,
  `locataire` varchar(100) DEFAULT NULL,
  `local` varchar(100) DEFAULT NULL,
  `date_saisir` date DEFAULT NULL,
  `delai_accorder` date DEFAULT NULL,
  `saisir_par` varchar(100) DEFAULT NULL,
  `etat` varchar(100) DEFAULT NULL,
  `reporter_par` varchar(100) DEFAULT NULL,
  `date_saisir_report` datetime DEFAULT NULL,
  `objet_report` longtext DEFAULT NULL,
  `date_report` date DEFAULT NULL,
  `cloturer_par` varchar(100) DEFAULT NULL,
  `commentaire_cloture` longtext DEFAULT NULL,
  `date_cloture` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

-- --------------------------------------------------------

--
-- Structure de la table `historique_visite_mandat`
--

CREATE TABLE `historique_visite_mandat` (
  `id` int(11) NOT NULL,
  `visite_mandat` varchar(50) NOT NULL,
  `mandat` varchar(50) NOT NULL,
  `date_prevue` date NOT NULL,
  `date_heure` datetime DEFAULT NULL,
  `gestionnaire` varchar(50) DEFAULT NULL,
  `preuve_visite` varchar(255) DEFAULT NULL,
  `video_visite` varchar(255) DEFAULT NULL,
  `reponse_question` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`reponse_question`)),
  `rapport` text DEFAULT NULL,
  `etat` varchar(20) NOT NULL DEFAULT 'En attente',
  `rang` int(11) NOT NULL DEFAULT 1,
  `nombre_visite` int(11) NOT NULL DEFAULT 1,
  `lat_gestionnaire` decimal(10,7) DEFAULT NULL,
  `lng_gestionnaire` decimal(10,7) DEFAULT NULL,
  `precision_gps` int(11) DEFAULT NULL,
  `distance_m` int(11) DEFAULT NULL,
  `valide_par` varchar(50) DEFAULT NULL,
  `date_validation` datetime DEFAULT NULL,
  `rejete_par` varchar(50) DEFAULT NULL,
  `date_rejet` datetime DEFAULT NULL,
  `motif_rejet` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Structure de la table `info_client`
--

CREATE TABLE `info_client` (
  `id_client` varchar(100) NOT NULL,
  `nom_prenom` varchar(100) DEFAULT NULL,
  `telephone` varchar(100) DEFAULT NULL,
  `profession` varchar(100) DEFAULT NULL,
  `adresse_loyal` varchar(100) DEFAULT NULL,
  `loyer` varchar(100) DEFAULT NULL,
  `urgence_nom_prenom` varchar(100) DEFAULT NULL,
  `urgence_profession` varchar(100) DEFAULT NULL,
  `urgence_telephone` varchar(100) DEFAULT NULL,
  `urgence_affinite` varchar(100) DEFAULT NULL,
  `np_nom_prenom` varchar(100) DEFAULT NULL,
  `np_telephone` varchar(100) DEFAULT NULL,
  `np_profession` varchar(100) DEFAULT NULL,
  `np_affinite` varchar(100) DEFAULT NULL,
  `nom_mandat` varchar(100) DEFAULT NULL,
  `personne` varchar(100) DEFAULT NULL,
  `etat` varchar(200) DEFAULT NULL,
  `date_enregistrement` date DEFAULT NULL,
  `commentaire_client` longtext DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

-- --------------------------------------------------------

--
-- Structure de la table `libelle_type_lieu`
--

CREATE TABLE `libelle_type_lieu` (
  `libelle_type_lieu_id` int(11) NOT NULL,
  `libelle` varchar(100) NOT NULL,
  `etat` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

-- --------------------------------------------------------

--
-- Structure de la table `local`
--

CREATE TABLE `local` (
  `code` varchar(200) NOT NULL,
  `intitule` varchar(100) NOT NULL,
  `details` text NOT NULL,
  `reference_cie` varchar(100) NOT NULL,
  `reference_sodeci` varchar(100) NOT NULL,
  `url` varchar(100) NOT NULL,
  `prix_loyer1` varchar(100) NOT NULL,
  `prix_loyer2` varchar(100) NOT NULL,
  `statut` varchar(100) DEFAULT NULL,
  `visibilite` varchar(100) DEFAULT NULL,
  `mandat` varchar(500) NOT NULL,
  `motif` varchar(200) NOT NULL,
  `etat` varchar(100) NOT NULL,
  `releve_entree_cie` varchar(100) DEFAULT NULL,
  `releve_sortie_cie` varchar(100) DEFAULT NULL,
  `type_compteur_cie` varchar(100) DEFAULT NULL,
  `releve_entree_eau` varchar(100) DEFAULT NULL,
  `releve_sortie_eau` varchar(100) DEFAULT NULL,
  `type_compteur_eau` varchar(100) DEFAULT NULL,
  `nombre_piece` varchar(100) DEFAULT NULL,
  `autre_observation` varchar(100) DEFAULT NULL,
  `appartement` varchar(100) DEFAULT NULL,
  `internet` varchar(100) DEFAULT NULL,
  `motif_local_inactif` longtext DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

-- --------------------------------------------------------

--
-- Structure de la table `locataire`
--

CREATE TABLE `locataire` (
  `matricule` varchar(200) NOT NULL,
  `nom_prenom` varchar(100) NOT NULL,
  `profession` varchar(100) NOT NULL,
  `telephone` varchar(20) NOT NULL,
  `mdp` varchar(100) DEFAULT NULL,
  `whatsapp` varchar(20) NOT NULL,
  `email` varchar(100) NOT NULL,
  `adresse` varchar(100) NOT NULL,
  `details` text NOT NULL,
  `adresse_professionnelle` varchar(100) NOT NULL,
  `nom_personne` varchar(100) NOT NULL,
  `adresse_personne` varchar(100) NOT NULL,
  `affinite` varchar(100) NOT NULL,
  `profession_personne` varchar(100) NOT NULL,
  `telephone_personne` varchar(100) NOT NULL,
  `photo` varchar(100) DEFAULT NULL,
  `statut` varchar(300) NOT NULL,
  `mode_paiement` varchar(100) NOT NULL,
  `saisi_par` varchar(100) NOT NULL,
  `etat` varchar(100) NOT NULL,
  `date_naissance` date DEFAULT NULL,
  `lieu_naissance` varchar(100) DEFAULT NULL,
  `type_piece` varchar(100) DEFAULT NULL,
  `numero_piece` int(100) DEFAULT NULL,
  `date_edition` date DEFAULT NULL,
  `date_expiration` date DEFAULT NULL,
  `sexe` varchar(100) DEFAULT NULL,
  `solde_compte` varchar(100) DEFAULT NULL,
  `etat_compte` varchar(100) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

-- --------------------------------------------------------

--
-- Structure de la table `locataire_fichier`
--

CREATE TABLE `locataire_fichier` (
  `id` int(10) UNSIGNED NOT NULL,
  `locataire` varchar(200) NOT NULL,
  `local` varchar(100) DEFAULT NULL,
  `reservation` varchar(200) DEFAULT NULL,
  `libelle` varchar(150) NOT NULL,
  `nom_fichier` varchar(255) DEFAULT NULL,
  `type_fichier` varchar(100) DEFAULT NULL,
  `taille` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `chemin` varchar(500) NOT NULL DEFAULT '',
  `fichier` longblob NOT NULL,
  `est_photo_profil` tinyint(1) NOT NULL DEFAULT 0,
  `saisi_par` varchar(100) DEFAULT NULL,
  `date_enregistrement` date NOT NULL,
  `heure_enregistrement` time NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

-- --------------------------------------------------------

--
-- Structure de la table `loyer`
--

CREATE TABLE `loyer` (
  `numero` varchar(200) NOT NULL,
  `local` varchar(100) NOT NULL,
  `locataire` varchar(100) NOT NULL,
  `contrat` varchar(300) NOT NULL,
  `montant` varchar(100) NOT NULL,
  `avance` varchar(300) NOT NULL,
  `reste` varchar(300) NOT NULL,
  `code_mois` varchar(200) NOT NULL,
  `mois` varchar(300) NOT NULL,
  `annee` varchar(300) NOT NULL,
  `date_echeance` date NOT NULL,
  `type` varchar(200) NOT NULL,
  `etat` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

-- --------------------------------------------------------

--
-- Structure de la table `loyer_reechelonne`
--

CREATE TABLE `loyer_reechelonne` (
  `id_reechelonnement` varchar(100) NOT NULL,
  `mandat` varchar(100) NOT NULL,
  `locataire` varchar(100) NOT NULL,
  `loyer` varchar(100) NOT NULL,
  `contrat` varchar(100) NOT NULL,
  `local` varchar(100) NOT NULL,
  `montant` varchar(100) NOT NULL,
  `mois` varchar(50) NOT NULL,
  `annee` varchar(10) NOT NULL,
  `etat` varchar(50) NOT NULL DEFAULT 'Rééchelonné',
  `part` varchar(10) NOT NULL,
  `nb_parts` varchar(10) NOT NULL,
  `saisi_par` varchar(100) NOT NULL,
  `date_reechelonnement` datetime NOT NULL,
  `id_paiement` varchar(200) DEFAULT NULL,
  `date_paiement` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Structure de la table `loyer_souffrance`
--

CREATE TABLE `loyer_souffrance` (
  `id` varchar(100) NOT NULL,
  `mandat` varchar(100) DEFAULT NULL,
  `contrat` varchar(100) DEFAULT NULL,
  `locataire` varchar(100) DEFAULT NULL,
  `loyer` longtext DEFAULT NULL CHECK (json_valid(`loyer`)),
  `cibler_par` varchar(100) DEFAULT NULL,
  `agents` longtext DEFAULT NULL CHECK (json_valid(`agents`)),
  `commentaire` longtext DEFAULT NULL,
  `date` date DEFAULT NULL,
  `etat` varchar(100) DEFAULT NULL,
  `objet_validation` longtext DEFAULT NULL,
  `valider_par` varchar(100) DEFAULT NULL,
  `date_validation` datetime DEFAULT NULL,
  `objet_rejet` longtext DEFAULT NULL,
  `date_rejet` datetime DEFAULT NULL,
  `rejeter_par` varchar(100) DEFAULT NULL,
  `cloturer_par` varchar(100) DEFAULT NULL,
  `date_cloture` datetime DEFAULT NULL,
  `commentaire_cloture` longtext NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

-- --------------------------------------------------------

--
-- Structure de la table `mandant`
--

CREATE TABLE `mandant` (
  `matricule` varchar(200) NOT NULL,
  `nom_prenom` varchar(100) NOT NULL,
  `profession` varchar(100) NOT NULL,
  `telephone` varchar(20) NOT NULL,
  `mdp` varchar(100) DEFAULT NULL,
  `email` varchar(100) NOT NULL,
  `adresse` varchar(100) NOT NULL,
  `details` text NOT NULL,
  `photo` varchar(100) DEFAULT NULL,
  `etat` varchar(100) NOT NULL,
  `date_naissance` date DEFAULT NULL,
  `lieu_naissance` varchar(150) DEFAULT NULL,
  `type_piece` varchar(50) DEFAULT NULL,
  `numero_piece` varchar(100) DEFAULT NULL,
  `date_edition` date DEFAULT NULL,
  `date_expiration` date DEFAULT NULL,
  `compte_gerance` varchar(100) DEFAULT NULL,
  `date_creation` datetime DEFAULT current_timestamp(),
  `sexe` varchar(10) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

-- --------------------------------------------------------

--
-- Structure de la table `mandant_gestionnaire`
--

CREATE TABLE `mandant_gestionnaire` (
  `id` varchar(100) NOT NULL,
  `mandant` varchar(100) NOT NULL,
  `gestionnaire` varchar(100) NOT NULL,
  `etat` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

-- --------------------------------------------------------

--
-- Structure de la table `mandant_service`
--

CREATE TABLE `mandant_service` (
  `id` varchar(100) NOT NULL,
  `mandant` varchar(100) DEFAULT NULL,
  `mandat` varchar(100) DEFAULT NULL,
  `service` varchar(100) DEFAULT NULL,
  `etat` varchar(100) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

-- --------------------------------------------------------

--
-- Structure de la table `mandant_tokens`
--

CREATE TABLE `mandant_tokens` (
  `token_id` varchar(100) NOT NULL,
  `mandant` varchar(100) DEFAULT NULL,
  `token` varchar(100) DEFAULT NULL,
  `date_heure` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

-- --------------------------------------------------------

--
-- Structure de la table `mandat`
--

CREATE TABLE `mandat` (
  `numero` varchar(200) NOT NULL,
  `intitule` varchar(100) NOT NULL,
  `pays` varchar(100) NOT NULL,
  `ville` varchar(100) NOT NULL,
  `quartier` varchar(100) NOT NULL,
  `adresse` varchar(100) NOT NULL,
  `details` text NOT NULL,
  `numero_rccm` varchar(100) NOT NULL,
  `mandant` varchar(500) NOT NULL,
  `taux_gestion` varchar(100) NOT NULL,
  `statut` varchar(200) NOT NULL,
  `type` varchar(200) NOT NULL,
  `etat` varchar(100) NOT NULL,
  `ilot` varchar(100) DEFAULT NULL,
  `lot` varchar(100) DEFAULT NULL,
  `type_bien` varchar(100) DEFAULT NULL,
  `visibilite` varchar(100) DEFAULT NULL,
  `desactiver_le` date DEFAULT NULL,
  `desactiver_par` varchar(100) DEFAULT NULL,
  `commentaire_desactivation` longtext DEFAULT NULL,
  `creance_SODECI` varchar(100) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

-- --------------------------------------------------------

--
-- Structure de la table `mandat_agent_amenagement`
--

CREATE TABLE `mandat_agent_amenagement` (
  `id` varchar(100) NOT NULL,
  `mandat` varchar(100) DEFAULT NULL,
  `agent` varchar(100) DEFAULT NULL,
  `etat` varchar(100) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

-- --------------------------------------------------------

--
-- Structure de la table `media_bien`
--

CREATE TABLE `media_bien` (
  `id` int(11) NOT NULL,
  `achat_id` varchar(100) NOT NULL,
  `photo` longblob DEFAULT NULL,
  `type_photo` varchar(100) DEFAULT NULL,
  `etat` varchar(100) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

-- --------------------------------------------------------

--
-- Structure de la table `mode_reglement_mandant`
--

CREATE TABLE `mode_reglement_mandant` (
  `id` varchar(100) NOT NULL,
  `mode_reglement` varchar(100) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `mandant` varchar(100) DEFAULT NULL,
  `etat` varchar(100) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

-- --------------------------------------------------------

--
-- Structure de la table `mode_reglement_mandat`
--

CREATE TABLE `mode_reglement_mandat` (
  `id` varchar(100) NOT NULL,
  `mode_reglement` varchar(100) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `mandat` varchar(100) DEFAULT NULL,
  `etat` varchar(100) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

-- --------------------------------------------------------

--
-- Structure de la table `mouvement_caisse`
--

CREATE TABLE `mouvement_caisse` (
  `id` varchar(100) NOT NULL,
  `caisse_source` varchar(100) DEFAULT NULL,
  `caisse_destinnataire` varchar(100) DEFAULT NULL,
  `loyers` longtext DEFAULT NULL CHECK (json_valid(`loyers`)),
  `montant` varchar(100) DEFAULT NULL,
  `objet` text DEFAULT NULL,
  `agent` varchar(100) DEFAULT NULL,
  `date` date DEFAULT NULL,
  `heure` time DEFAULT NULL,
  `etat` varchar(100) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

-- --------------------------------------------------------

--
-- Structure de la table `notification-apk-mandant`
--

CREATE TABLE `notification-apk-mandant` (
  `id` varchar(100) NOT NULL,
  `mandant` varchar(100) DEFAULT NULL,
  `mandat` varchar(100) DEFAULT NULL,
  `type` varchar(100) DEFAULT NULL,
  `titre` varchar(100) DEFAULT NULL,
  `message` longtext DEFAULT NULL,
  `date` date DEFAULT NULL,
  `heure` time DEFAULT NULL,
  `statut` varchar(100) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

-- --------------------------------------------------------

--
-- Structure de la table `notifications`
--

CREATE TABLE `notifications` (
  `id` int(11) NOT NULL,
  `objet` varchar(255) NOT NULL,
  `titre` varchar(255) NOT NULL,
  `text` longtext NOT NULL,
  `date` datetime NOT NULL,
  `user` int(11) NOT NULL,
  `fichier` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

-- --------------------------------------------------------

--
-- Structure de la table `notifications_app`
--

CREATE TABLE `notifications_app` (
  `id` varchar(100) NOT NULL,
  `locataire` varchar(100) DEFAULT NULL,
  `type` varchar(100) DEFAULT NULL,
  `titre` varchar(100) DEFAULT NULL,
  `message` longtext DEFAULT NULL,
  `date` datetime DEFAULT NULL,
  `statut` varchar(100) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

-- --------------------------------------------------------

--
-- Structure de la table `nouvelle_reclamation`
--

CREATE TABLE `nouvelle_reclamation` (
  `reclamation_id` varchar(100) NOT NULL,
  `ordre` varchar(100) DEFAULT NULL,
  `cilble` varchar(100) DEFAULT NULL,
  `mandant` varchar(100) DEFAULT NULL,
  `mandat` varchar(100) DEFAULT NULL,
  `locataire` varchar(100) DEFAULT NULL,
  `contrat` varchar(100) DEFAULT NULL,
  `local` varchar(100) DEFAULT NULL,
  `titre` varchar(100) DEFAULT NULL,
  `objet` longtext DEFAULT NULL,
  `date_reclamation` date DEFAULT NULL,
  `heure_reclamation` time DEFAULT NULL,
  `saisir_par` varchar(100) DEFAULT NULL,
  `etat` varchar(100) DEFAULT NULL,
  `agent_traiteur` varchar(100) DEFAULT NULL,
  `niveau_reclamation` varchar(100) DEFAULT NULL,
  `observation` longtext DEFAULT NULL,
  `cible_charge` varchar(100) DEFAULT NULL,
  `facture` varchar(100) DEFAULT NULL,
  `date_debut_traitement` date DEFAULT NULL,
  `date_fin_traitement` date DEFAULT NULL,
  `preuve_reclamation` varchar(100) DEFAULT NULL,
  `nom_prenon_agent` varchar(100) DEFAULT NULL,
  `telephone_agent` varchar(100) DEFAULT NULL,
  `date_validation` date DEFAULT NULL,
  `heure_validation` time DEFAULT NULL,
  `valider_par` varchar(100) DEFAULT NULL,
  `rejeter_par` varchar(100) DEFAULT NULL,
  `motif_rejet` longtext DEFAULT NULL,
  `date_rejet` date DEFAULT NULL,
  `cloturer_par` varchar(100) DEFAULT NULL,
  `preuve_cloture` varchar(100) DEFAULT NULL,
  `commentaire_cloture` longtext DEFAULT NULL,
  `date_cloture` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

-- --------------------------------------------------------

--
-- Structure de la table `observation_reservation_site`
--

CREATE TABLE `observation_reservation_site` (
  `id` int(11) NOT NULL,
  `reservation_client` varchar(100) DEFAULT NULL,
  `observateur` varchar(100) DEFAULT NULL,
  `contenu` longtext DEFAULT NULL,
  `date_saisir` date DEFAULT NULL,
  `heure_saisir` time DEFAULT NULL,
  `etat` varchar(100) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

-- --------------------------------------------------------

--
-- Structure de la table `offre_emploi`
--

CREATE TABLE `offre_emploi` (
  `id` varchar(100) NOT NULL,
  `titre` varchar(100) DEFAULT NULL,
  `description` longtext DEFAULT NULL,
  `date_publication` datetime DEFAULT NULL,
  `statut` varchar(100) DEFAULT NULL,
  `lieu` varchar(100) DEFAULT NULL,
  `type_contrat` varchar(100) DEFAULT NULL,
  `date_limite` date DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

-- --------------------------------------------------------

--
-- Structure de la table `operations`
--

CREATE TABLE `operations` (
  `operation_id` varchar(100) NOT NULL,
  `date` date NOT NULL,
  `heure` time NOT NULL,
  `montant` varchar(100) NOT NULL,
  `frais` varchar(100) NOT NULL,
  `montant_total` varchar(100) DEFAULT NULL,
  `type` varchar(100) DEFAULT NULL,
  `expediteur` varchar(100) DEFAULT NULL,
  `destinataire` varchar(100) DEFAULT NULL,
  `mode_reglement` varchar(100) DEFAULT NULL,
  `numero_reglement` varchar(100) DEFAULT NULL,
  `charge_fixe` longtext DEFAULT NULL CHECK (json_valid(`charge_fixe`)),
  `charge_mandant` longtext DEFAULT NULL CHECK (json_valid(`charge_mandant`)),
  `produit` longtext DEFAULT NULL CHECK (json_valid(`produit`)),
  `charge_exceptionnelle` longtext DEFAULT NULL CHECK (json_valid(`charge_exceptionnelle`)),
  `appel_loyer` longtext DEFAULT NULL,
  `regule_charge` longtext DEFAULT NULL CHECK (json_valid(`regule_charge`)),
  `saisir_par` varchar(100) DEFAULT NULL,
  `mois` varchar(100) DEFAULT NULL,
  `annee` varchar(100) DEFAULT NULL,
  `etat` varchar(100) DEFAULT NULL,
  `valider_par` varchar(100) DEFAULT NULL,
  `observations` longtext DEFAULT NULL CHECK (json_valid(`observations`)),
  `commentaire_validation` text DEFAULT NULL,
  `commentaire_rejete` text DEFAULT NULL,
  `date_repport` date DEFAULT NULL,
  `motif_repport` longtext DEFAULT NULL,
  `executer_par` varchar(100) DEFAULT NULL,
  `preuve_executeur` longblob DEFAULT NULL,
  `type_preuve` varchar(100) DEFAULT NULL,
  `observation_executeur` text DEFAULT NULL,
  `date_execution` datetime DEFAULT NULL,
  `cloturer_par` varchar(100) DEFAULT NULL,
  `observation_cloture` text DEFAULT NULL,
  `date_cloture` datetime DEFAULT NULL,
  `motif_rejet_execution` longtext DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

-- --------------------------------------------------------

--
-- Structure de la table `ouvrier`
--

CREATE TABLE `ouvrier` (
  `id_ouvrier` varchar(100) NOT NULL,
  `nom_prenom` varchar(300) NOT NULL,
  `specialite` varchar(300) NOT NULL,
  `contact` varchar(200) NOT NULL,
  `details` text NOT NULL,
  `etat` varchar(300) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

-- --------------------------------------------------------

--
-- Structure de la table `paiement`
--

CREATE TABLE `paiement` (
  `id_paiement` varchar(200) NOT NULL,
  `montant` varchar(100) NOT NULL,
  `penalite` varchar(100) DEFAULT NULL,
  `charge` varchar(100) DEFAULT NULL,
  `frais` varchar(100) DEFAULT NULL,
  `recu_de` varchar(100) NOT NULL,
  `nom_prenom` varchar(300) DEFAULT NULL,
  `date_paiement` date NOT NULL,
  `heure_paiement` time DEFAULT NULL,
  `mode_reglement` varchar(100) NOT NULL,
  `numero_reglement` varchar(100) NOT NULL,
  `choix_paiement` varchar(100) DEFAULT NULL,
  `id_transaction` varchar(100) DEFAULT NULL,
  `service` varchar(100) DEFAULT NULL,
  `caisse` varchar(300) NOT NULL,
  `type` varchar(300) NOT NULL,
  `id_loyer` varchar(200) NOT NULL,
  `saisi_par` varchar(200) NOT NULL,
  `etat` varchar(100) NOT NULL,
  `montant_facture` varchar(100) DEFAULT NULL,
  `transferer_par` varchar(100) DEFAULT NULL,
  `date_transfert` datetime DEFAULT NULL,
  `transferer_a` varchar(100) DEFAULT NULL,
  `objet_transfert` longtext DEFAULT NULL,
  `statut` varchar(100) DEFAULT NULL,
  `demander_par` varchar(100) DEFAULT NULL,
  `date_demande` datetime DEFAULT NULL,
  `preuve_demande` varchar(100) DEFAULT NULL,
  `demander_a` varchar(100) DEFAULT NULL,
  `valider_par` varchar(100) DEFAULT NULL,
  `commentaire_validation` varchar(100) DEFAULT NULL,
  `date_validation` datetime DEFAULT NULL,
  `rejeter_par` varchar(100) DEFAULT NULL,
  `commentaire_par` longtext DEFAULT NULL,
  `date_rejet` date DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

-- --------------------------------------------------------

--
-- Structure de la table `paiement_charge_locataire`
--

CREATE TABLE `paiement_charge_locataire` (
  `id` varchar(100) NOT NULL,
  `mandat` varchar(100) DEFAULT NULL,
  `locataire` varchar(100) DEFAULT NULL,
  `periode` varchar(100) DEFAULT NULL,
  `date_heure` datetime DEFAULT NULL,
  `loyer` varchar(100) DEFAULT NULL,
  `etat` varchar(100) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

-- --------------------------------------------------------

--
-- Structure de la table `paiement_partiel`
--

CREATE TABLE `paiement_partiel` (
  `id` varchar(100) NOT NULL,
  `paiement` varchar(100) DEFAULT NULL,
  `locataire` varchar(100) DEFAULT NULL,
  `date` date DEFAULT NULL,
  `heure` time DEFAULT NULL,
  `etat` varchar(100) DEFAULT NULL,
  `valider_par` varchar(100) DEFAULT NULL,
  `commentaire_validation` longtext DEFAULT NULL,
  `date_validation` datetime DEFAULT NULL,
  `annuler_par` varchar(100) DEFAULT NULL,
  `motif_annulation` longtext DEFAULT NULL,
  `date_annulation` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

-- --------------------------------------------------------

--
-- Structure de la table `partenaire`
--

CREATE TABLE `partenaire` (
  `id_partenaire` varchar(100) NOT NULL,
  `intitule` varchar(300) NOT NULL,
  `nom_prenom` varchar(300) NOT NULL,
  `fonction` varchar(300) NOT NULL,
  `siege_social` varchar(300) NOT NULL,
  `contact` varchar(300) NOT NULL,
  `email` varchar(200) DEFAULT NULL,
  `latitude` varchar(100) DEFAULT NULL,
  `longitude` varchar(100) DEFAULT NULL,
  `details` text NOT NULL,
  `photo` longblob NOT NULL,
  `type_photo` varchar(200) NOT NULL,
  `photo_logo` longblob DEFAULT NULL,
  `type_photo_logo` varchar(100) DEFAULT NULL,
  `date_saisie` date NOT NULL,
  `categorie` varchar(100) DEFAULT NULL,
  `saisi_par` varchar(200) NOT NULL,
  `etat` varchar(300) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

-- --------------------------------------------------------

--
-- Structure de la table `penalite`
--

CREATE TABLE `penalite` (
  `penalite_id` varchar(100) NOT NULL,
  `mandat` varchar(100) DEFAULT NULL,
  `locataire` varchar(100) DEFAULT NULL,
  `contrat` varchar(100) DEFAULT NULL,
  `loyer` varchar(100) DEFAULT NULL,
  `montant` varchar(100) DEFAULT NULL,
  `periode` varchar(100) DEFAULT NULL,
  `objet` text DEFAULT NULL,
  `date` date DEFAULT NULL,
  `sair_par` varchar(100) DEFAULT NULL,
  `etat` varchar(100) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

-- --------------------------------------------------------

--
-- Structure de la table `personne_contacter`
--

CREATE TABLE `personne_contacter` (
  `id` varchar(100) NOT NULL,
  `nom_prenom` varchar(100) NOT NULL,
  `profession` varchar(100) NOT NULL,
  `adresse` varchar(100) NOT NULL,
  `contact` varchar(100) NOT NULL,
  `affinite` varchar(100) NOT NULL,
  `mandat` varchar(100) NOT NULL,
  `locataire` varchar(100) NOT NULL,
  `date` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

-- --------------------------------------------------------

--
-- Structure de la table `photo_local`
--

CREATE TABLE `photo_local` (
  `id` varchar(100) NOT NULL,
  `local` varchar(100) NOT NULL,
  `photo` varchar(200) DEFAULT NULL,
  `date_ajout` date DEFAULT NULL,
  `etat` varchar(100) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

-- --------------------------------------------------------

--
-- Structure de la table `photo_mandat`
--

CREATE TABLE `photo_mandat` (
  `id` varchar(100) NOT NULL,
  `mandat` varchar(100) DEFAULT NULL,
  `photo` varchar(100) DEFAULT NULL,
  `etat` varchar(100) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

-- --------------------------------------------------------

--
-- Structure de la table `preavis`
--

CREATE TABLE `preavis` (
  `id_preavis` varchar(100) NOT NULL,
  `id_contrat` varchar(100) NOT NULL,
  `local` varchar(100) NOT NULL,
  `locataire` varchar(100) NOT NULL,
  `date_preavis` date NOT NULL,
  `motif` longtext DEFAULT NULL,
  `etat` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

-- --------------------------------------------------------

--
-- Structure de la table `prime`
--

CREATE TABLE `prime` (
  `id` varchar(100) NOT NULL,
  `montant` varchar(100) NOT NULL,
  `prospect` varchar(100) NOT NULL,
  `agent` varchar(100) NOT NULL,
  `date_prime` date NOT NULL,
  `heure_prime` time NOT NULL,
  `details` text NOT NULL,
  `etat` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

-- --------------------------------------------------------

--
-- Structure de la table `produit`
--

CREATE TABLE `produit` (
  `reference` varchar(100) NOT NULL,
  `designation` varchar(100) NOT NULL,
  `prix` varchar(100) NOT NULL,
  `quantite` varchar(100) NOT NULL,
  `montant` varchar(100) NOT NULL,
  `facture` varchar(100) NOT NULL,
  `etat` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

-- --------------------------------------------------------

--
-- Structure de la table `profession`
--

CREATE TABLE `profession` (
  `profession_id` varchar(100) NOT NULL,
  `libelle` varchar(100) DEFAULT NULL,
  `description` longtext DEFAULT NULL,
  `etat` varchar(100) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

-- --------------------------------------------------------

--
-- Structure de la table `promo_local`
--

CREATE TABLE `promo_local` (
  `id` int(11) NOT NULL,
  `local` varchar(100) DEFAULT NULL,
  `libelle` longtext DEFAULT NULL,
  `date_debut` date DEFAULT NULL,
  `date_fin` date DEFAULT NULL,
  `etat` varchar(100) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

-- --------------------------------------------------------

--
-- Structure de la table `proposition_bien`
--

CREATE TABLE `proposition_bien` (
  `id` varchar(100) NOT NULL,
  `nom_prenom` varchar(100) DEFAULT NULL,
  `telephone` varchar(100) DEFAULT NULL,
  `adresse` varchar(100) DEFAULT NULL,
  `type` varchar(100) DEFAULT NULL,
  `description` longtext DEFAULT NULL,
  `photo` varchar(100) DEFAULT NULL,
  `etat` varchar(100) DEFAULT NULL,
  `date` datetime DEFAULT NULL,
  `observation_validation` longtext DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

-- --------------------------------------------------------

--
-- Structure de la table `prospect`
--

CREATE TABLE `prospect` (
  `id_prospect` varchar(100) NOT NULL,
  `nom_prenom` varchar(300) NOT NULL,
  `telephone` varchar(100) DEFAULT NULL,
  `mandat` varchar(100) DEFAULT NULL,
  `local` varchar(100) DEFAULT NULL,
  `details` text NOT NULL,
  `date_saisie` date NOT NULL,
  `saisi_par` varchar(200) NOT NULL,
  `etat` varchar(300) NOT NULL,
  `valider_par` varchar(100) DEFAULT NULL,
  `commentaire_validation` longtext DEFAULT NULL,
  `date_validation` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

-- --------------------------------------------------------

--
-- Structure de la table `publicite`
--

CREATE TABLE `publicite` (
  `id` varchar(100) NOT NULL,
  `titre` varchar(100) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `photo` longblob DEFAULT NULL,
  `type_photo` varchar(100) DEFAULT NULL,
  `date` date DEFAULT NULL,
  `heure` time DEFAULT NULL,
  `user_id` varchar(100) DEFAULT NULL,
  `etat` varchar(100) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

-- --------------------------------------------------------

--
-- Structure de la table `push_token`
--

CREATE TABLE `push_token` (
  `token_id` varchar(100) NOT NULL,
  `locataire` varchar(100) DEFAULT NULL,
  `tokens` varchar(100) DEFAULT NULL,
  `date` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

-- --------------------------------------------------------

--
-- Structure de la table `questions`
--

CREATE TABLE `questions` (
  `id` int(11) NOT NULL,
  `libelle` varchar(255) NOT NULL,
  `type_reponse` varchar(10) NOT NULL DEFAULT 'texte',
  `mandat_cible` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL CHECK (json_valid(`mandat_cible`)),
  `etat` varchar(20) NOT NULL DEFAULT 'Actif'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

-- --------------------------------------------------------

--
-- Structure de la table `rapport_caisse`
--

CREATE TABLE `rapport_caisse` (
  `rapport_id` varchar(100) NOT NULL,
  `caisse` varchar(100) DEFAULT NULL,
  `service` varchar(100) DEFAULT NULL,
  `montant` varchar(100) DEFAULT NULL,
  `locataire` varchar(100) DEFAULT NULL,
  `loyer` longtext DEFAULT NULL CHECK (json_valid(`loyer`)),
  `objet` text DEFAULT NULL,
  `date` date DEFAULT NULL,
  `heure` time DEFAULT NULL,
  `etat` varchar(100) NOT NULL,
  `saisir_par` varchar(100) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

-- --------------------------------------------------------

--
-- Structure de la table `rapport_loyer_soufrance`
--

CREATE TABLE `rapport_loyer_soufrance` (
  `id` varchar(100) NOT NULL,
  `loyer_souffrance` varchar(100) NOT NULL,
  `message` longtext NOT NULL CHECK (json_valid(`message`)),
  `reponse` longtext NOT NULL CHECK (json_valid(`reponse`)),
  `etat` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

-- --------------------------------------------------------

--
-- Structure de la table `rapport_virement`
--

CREATE TABLE `rapport_virement` (
  `id` varchar(100) NOT NULL,
  `operation_id` varchar(100) DEFAULT NULL,
  `locataire` varchar(100) DEFAULT NULL,
  `motif` longtext NOT NULL,
  `agents` longtext NOT NULL CHECK (json_valid(`agents`)),
  `cible_par` varchar(100) DEFAULT NULL,
  `delai_reponse` date DEFAULT NULL,
  `reponse` longtext DEFAULT NULL CHECK (json_valid(`reponse`)),
  `suivi_agents` longtext DEFAULT NULL,
  `date_heure` datetime NOT NULL,
  `etat_rapport` varchar(100) DEFAULT NULL,
  `statut_rappot` varchar(100) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

-- --------------------------------------------------------

--
-- Structure de la table `rechagement`
--

CREATE TABLE `rechagement` (
  `rechargement_id` varchar(100) NOT NULL,
  `locataire` varchar(100) DEFAULT NULL,
  `montant` varchar(100) DEFAULT NULL,
  `mode_reglement` varchar(100) DEFAULT NULL,
  `date` date DEFAULT NULL,
  `heure` time DEFAULT NULL,
  `etat` varchar(100) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

-- --------------------------------------------------------

--
-- Structure de la table `reclamation`
--

CREATE TABLE `reclamation` (
  `id` varchar(100) NOT NULL,
  `titre` varchar(100) NOT NULL,
  `objet` text NOT NULL,
  `mandat` varchar(100) DEFAULT NULL,
  `local` varchar(100) NOT NULL,
  `locataire` varchar(100) NOT NULL,
  `date_reclamation` date NOT NULL,
  `heure_reclamation` time NOT NULL,
  `gestionnaire` varchar(200) NOT NULL,
  `agent` varchar(100) NOT NULL,
  `ouvrier` varchar(200) NOT NULL,
  `etat` varchar(100) NOT NULL,
  `observation` text DEFAULT NULL,
  `valider_par` varchar(100) DEFAULT NULL,
  `commentaire_validation` longtext DEFAULT NULL,
  `date_validation` date DEFAULT NULL,
  `rejeter_par` varchar(100) DEFAULT NULL,
  `commentaire_rejet` longtext DEFAULT NULL,
  `executer_par` varchar(100) DEFAULT NULL,
  `commentaire_execution` longtext DEFAULT NULL,
  `preuve_execution` longblob DEFAULT NULL,
  `type_preuve` varchar(100) DEFAULT NULL,
  `date_execution` date DEFAULT NULL,
  `commentaire_rejet_execution` longtext DEFAULT NULL,
  `execution_rejeter_par` varchar(100) DEFAULT NULL,
  `cloturer_par` varchar(100) DEFAULT NULL,
  `commentaire_cloture` longtext DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

-- --------------------------------------------------------

--
-- Structure de la table `recu_loyer`
--

CREATE TABLE `recu_loyer` (
  `id` varchar(200) NOT NULL,
  `numero_facture` varchar(100) NOT NULL,
  `id_recu` varchar(200) NOT NULL,
  `contrat` varchar(200) NOT NULL,
  `local` varchar(200) NOT NULL,
  `locataire` varchar(200) NOT NULL,
  `mois` varchar(200) NOT NULL,
  `annee` varchar(200) NOT NULL,
  `loyer_nu` varchar(200) NOT NULL,
  `loyer_payer` varchar(200) NOT NULL,
  `charges_nu` varchar(200) NOT NULL,
  `charges_payer` varchar(200) NOT NULL,
  `total_nu` varchar(200) NOT NULL,
  `total_payer` varchar(200) NOT NULL,
  `date` date NOT NULL,
  `etat` varchar(200) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

-- --------------------------------------------------------

--
-- Structure de la table `report_loyer`
--

CREATE TABLE `report_loyer` (
  `report_id` varchar(100) NOT NULL,
  `locataire` varchar(100) DEFAULT NULL,
  `loyer` varchar(100) DEFAULT NULL,
  `date_report` date DEFAULT NULL,
  `motif_report` text DEFAULT NULL,
  `preuve_repport` varchar(100) DEFAULT NULL,
  `etat_report` varchar(100) DEFAULT NULL,
  `date` date DEFAULT NULL,
  `reporter_par` varchar(100) DEFAULT NULL,
  `valider_par` varchar(100) DEFAULT NULL,
  `commentaire_validation` text DEFAULT NULL,
  `date_validation` date DEFAULT NULL,
  `rejeter_par` varchar(100) DEFAULT NULL,
  `commentaire_rejete` text DEFAULT NULL,
  `date_rejete` date DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

-- --------------------------------------------------------

--
-- Structure de la table `reservation`
--

CREATE TABLE `reservation` (
  `id` varchar(100) NOT NULL,
  `mandat` varchar(200) DEFAULT NULL,
  `local` varchar(200) DEFAULT NULL,
  `locataire` varchar(200) DEFAULT NULL,
  `loyer_nu` varchar(200) DEFAULT NULL,
  `type` varchar(100) DEFAULT NULL,
  `date_entree` date DEFAULT NULL,
  `mode` varchar(100) DEFAULT NULL,
  `commercial` varchar(100) DEFAULT NULL,
  `prime_commercial` varchar(100) DEFAULT NULL,
  `montant_frais` varchar(100) DEFAULT NULL,
  `details` varchar(100) DEFAULT NULL,
  `date_saisie` date DEFAULT NULL,
  `etat` varchar(100) DEFAULT NULL,
  `caution_verser` int(100) DEFAULT NULL,
  `avance_verser` int(100) DEFAULT NULL,
  `frais_agence_verser` int(100) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

-- --------------------------------------------------------

--
-- Structure de la table `reservation_client`
--

CREATE TABLE `reservation_client` (
  `numero` varchar(255) NOT NULL,
  `local` varchar(100) DEFAULT NULL,
  `nom_prenom` varchar(255) NOT NULL,
  `telephone` varchar(20) NOT NULL,
  `email` varchar(255) NOT NULL,
  `fonction` varchar(100) DEFAULT NULL,
  `ville` varchar(100) NOT NULL,
  `type_bien` varchar(100) DEFAULT NULL,
  `details` varchar(255) DEFAULT NULL,
  `date` date NOT NULL,
  `heure_saisir` time DEFAULT NULL,
  `etat` varchar(50) DEFAULT NULL,
  `observation` longtext DEFAULT NULL,
  `user_id` int(100) DEFAULT NULL,
  `type_reservation` varchar(100) DEFAULT NULL,
  `date_fin` date DEFAULT NULL,
  `decision` varchar(100) DEFAULT NULL,
  `date_debut` date DEFAULT NULL,
  `frais_verser` varchar(100) DEFAULT NULL,
  `piece_identite` varchar(100) DEFAULT NULL,
  `passport` varchar(100) DEFAULT NULL,
  `attestation` varchar(100) DEFAULT NULL,
  `carte_consulaire` varchar(100) DEFAULT NULL,
  `trois_derniere_bulletin_salaire` varchar(100) DEFAULT NULL,
  `attestation_de_travail` varchar(100) DEFAULT NULL,
  `certificat_de_prise_de_service` varchar(100) DEFAULT NULL,
  `cloturer_par` varchar(100) DEFAULT NULL,
  `commentaire_cloture` longtext DEFAULT NULL,
  `date_cloture` date DEFAULT NULL,
  `observation_visite` longtext DEFAULT NULL,
  `date_visite` date DEFAULT NULL,
  `visiter_par` varchar(100) DEFAULT NULL,
  `etat_visite` varchar(100) DEFAULT NULL,
  `visite_cloturer_par` varchar(100) DEFAULT NULL,
  `commentaire_cloture_viste` longtext DEFAULT NULL,
  `date_cloture_visite` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

-- --------------------------------------------------------

--
-- Structure de la table `service`
--

CREATE TABLE `service` (
  `service_id` varchar(100) NOT NULL,
  `libelle_service` varchar(100) NOT NULL,
  `gestionnaire` varchar(100) NOT NULL,
  `etat` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

-- --------------------------------------------------------

--
-- Structure de la table `service_contencieux`
--

CREATE TABLE `service_contencieux` (
  `id` varchar(100) NOT NULL,
  `mandat` varchar(100) DEFAULT NULL,
  `locataire` varchar(100) DEFAULT NULL,
  `contrat` varchar(100) DEFAULT NULL,
  `local` varchar(100) DEFAULT NULL,
  `titre` varchar(100) DEFAULT NULL,
  `description` longtext DEFAULT NULL,
  `date_heure` datetime DEFAULT NULL,
  `saisir_par` varchar(100) DEFAULT NULL,
  `etat` varchar(100) DEFAULT NULL,
  `commentaire_validation` longtext DEFAULT NULL,
  `date_validation` datetime DEFAULT NULL,
  `valider_par` varchar(100) DEFAULT NULL,
  `rejeter_par` varchar(100) DEFAULT NULL,
  `commentaire_rejet` longtext DEFAULT NULL,
  `date_rejet` datetime DEFAULT NULL,
  `cloturer_par` varchar(100) DEFAULT NULL,
  `commentaire_cloture` longtext DEFAULT NULL,
  `date_cloture` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

-- --------------------------------------------------------

--
-- Structure de la table `service_locataire`
--

CREATE TABLE `service_locataire` (
  `id` varchar(100) NOT NULL,
  `service_id` varchar(100) NOT NULL,
  `mandat` varchar(100) NOT NULL,
  `locataire` varchar(100) NOT NULL,
  `etat` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

-- --------------------------------------------------------

--
-- Structure de la table `service_paiement`
--

CREATE TABLE `service_paiement` (
  `service_id` varchar(100) NOT NULL,
  `libelle` varchar(100) DEFAULT NULL,
  `solde` varchar(100) DEFAULT NULL,
  `utilisateur` varchar(100) DEFAULT NULL,
  `etat` varchar(100) DEFAULT NULL,
  `frais` varchar(100) DEFAULT NULL,
  `solde_reserve` varchar(100) DEFAULT NULL,
  `solde_justifier` varchar(100) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

-- --------------------------------------------------------

--
-- Structure de la table `sous_categorie`
--

CREATE TABLE `sous_categorie` (
  `id` varchar(100) NOT NULL,
  `intitule` varchar(100) NOT NULL,
  `categorie` varchar(100) NOT NULL,
  `etat` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

-- --------------------------------------------------------

--
-- Structure de la table `sous_categorie_mandat`
--

CREATE TABLE `sous_categorie_mandat` (
  `id` int(11) NOT NULL,
  `sous_categorie` varchar(100) NOT NULL,
  `mandat` varchar(100) NOT NULL,
  `etat` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

-- --------------------------------------------------------

--
-- Structure de la table `transaction`
--

CREATE TABLE `transaction` (
  `numero` varchar(250) NOT NULL,
  `date` date NOT NULL,
  `heure` time NOT NULL,
  `montant` varchar(250) NOT NULL,
  `frais` varchar(250) NOT NULL,
  `montant_total` varchar(250) NOT NULL,
  `type` varchar(250) NOT NULL,
  `expediteur` varchar(250) NOT NULL,
  `destinataire` varchar(250) NOT NULL,
  `mode_reglement` varchar(250) NOT NULL,
  `numero_reglement` varchar(250) NOT NULL,
  `valider_par` varchar(250) NOT NULL,
  `objet` varchar(300) NOT NULL,
  `etat` varchar(250) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

-- --------------------------------------------------------

--
-- Structure de la table `type_article`
--

CREATE TABLE `type_article` (
  `id_type` varchar(100) NOT NULL,
  `libelle` varchar(100) DEFAULT NULL,
  `detail` longtext DEFAULT NULL,
  `etat` varchar(100) DEFAULT NULL,
  `user_id` varchar(100) DEFAULT NULL,
  `date_creation` date DEFAULT NULL,
  `heure_creation` time DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

-- --------------------------------------------------------

--
-- Structure de la table `type_lieu`
--

CREATE TABLE `type_lieu` (
  `type_lieu_id` int(11) NOT NULL,
  `libelle` varchar(100) NOT NULL,
  `etat` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

-- --------------------------------------------------------

--
-- Structure de la table `type_reservation`
--

CREATE TABLE `type_reservation` (
  `id_reservation` varchar(100) NOT NULL,
  `libelle` varchar(100) DEFAULT NULL,
  `duree` varchar(100) DEFAULT NULL,
  `frais` varchar(100) DEFAULT NULL,
  `description` longtext DEFAULT NULL,
  `etat` varchar(100) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

-- --------------------------------------------------------

--
-- Structure de la table `user_site`
--

CREATE TABLE `user_site` (
  `user_id` varchar(100) NOT NULL,
  `nom_prenom` varchar(200) NOT NULL,
  `email` varchar(100) NOT NULL,
  `login` varchar(100) DEFAULT NULL,
  `mdp` varchar(100) NOT NULL,
  `telephone` varchar(100) NOT NULL,
  `role` varchar(100) NOT NULL,
  `date_creation` date NOT NULL,
  `etat` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

-- --------------------------------------------------------

--
-- Structure de la table `utilisateur`
--

CREATE TABLE `utilisateur` (
  `id` varchar(200) NOT NULL,
  `login` varchar(250) DEFAULT NULL,
  `nom_prenom` varchar(200) DEFAULT NULL,
  `email` varchar(250) DEFAULT NULL,
  `mdp` varchar(250) DEFAULT NULL,
  `telephone` varchar(250) DEFAULT NULL,
  `matricule` varchar(250) DEFAULT NULL,
  `role` varchar(200) DEFAULT NULL,
  `fonction` varchar(250) DEFAULT NULL,
  `entreprise` varchar(250) DEFAULT NULL,
  `activite` varchar(250) DEFAULT NULL,
  `date_creation` date DEFAULT NULL,
  `photo` longblob DEFAULT NULL,
  `etat` varchar(250) NOT NULL,
  `acces_mdp` varchar(100) DEFAULT NULL,
  `derniere_connexion` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

-- --------------------------------------------------------

--
-- Structure de la table `visites_pages`
--

CREATE TABLE `visites_pages` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `visitor_id` varchar(64) NOT NULL,
  `page` varchar(500) DEFAULT NULL,
  `titre_page` varchar(255) DEFAULT NULL,
  `referer` varchar(1000) DEFAULT NULL,
  `date_visite` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

-- --------------------------------------------------------

--
-- Structure de la table `visiteur`
--

CREATE TABLE `visiteur` (
  `id` int(11) NOT NULL,
  `date_connexion` date NOT NULL,
  `heure_connexion` time NOT NULL,
  `date_deconnexion` date NOT NULL,
  `heure_deconnexion` time NOT NULL,
  `duree_date` varchar(250) NOT NULL,
  `duree_heure` varchar(250) NOT NULL,
  `reference` varchar(250) NOT NULL,
  `etat_connexion` varchar(250) NOT NULL,
  `ip_adresse` varchar(45) DEFAULT NULL,
  `pays` varchar(100) DEFAULT NULL,
  `ville` varchar(100) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

-- --------------------------------------------------------

--
-- Structure de la table `visiteurs`
--

CREATE TABLE `visiteurs` (
  `id` int(10) UNSIGNED NOT NULL,
  `visitor_id` varchar(64) NOT NULL,
  `ip` varchar(45) DEFAULT NULL,
  `pays` varchar(100) DEFAULT NULL,
  `code_pays` varchar(10) DEFAULT NULL,
  `region` varchar(150) DEFAULT NULL,
  `ville` varchar(150) DEFAULT NULL,
  `latitude` decimal(10,7) DEFAULT NULL,
  `longitude` decimal(10,7) DEFAULT NULL,
  `timezone` varchar(100) DEFAULT NULL,
  `navigateur` varchar(100) DEFAULT NULL,
  `systeme` varchar(100) DEFAULT NULL,
  `appareil` varchar(50) DEFAULT NULL,
  `user_agent` text DEFAULT NULL,
  `premiere_visite` datetime NOT NULL,
  `derniere_visite` datetime NOT NULL,
  `nombre_visites` int(10) UNSIGNED NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

-- --------------------------------------------------------

--
-- Structure de la table `visite_bien`
--

CREATE TABLE `visite_bien` (
  `id` varchar(100) NOT NULL,
  `bien_a_vendre` varchar(100) DEFAULT NULL,
  `rapport` longtext DEFAULT NULL,
  `date_heure` datetime DEFAULT NULL,
  `visiter_par` varchar(100) DEFAULT NULL,
  `etat` varchar(100) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

-- --------------------------------------------------------

--
-- Structure de la table `visite_client`
--

CREATE TABLE `visite_client` (
  `visite_id` varchar(100) NOT NULL,
  `reservation` varchar(100) DEFAULT NULL,
  `local` varchar(100) DEFAULT NULL,
  `etat` varchar(100) DEFAULT NULL,
  `executer_par` varchar(100) DEFAULT NULL,
  `commentaire_execution` longtext DEFAULT NULL,
  `date_execution` datetime DEFAULT NULL,
  `cloturer_par` varchar(100) DEFAULT NULL,
  `commentaire_cloture` longtext DEFAULT NULL,
  `date_cloture` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

-- --------------------------------------------------------

--
-- Structure de la table `visite_mandat`
--

CREATE TABLE `visite_mandat` (
  `id` varchar(50) NOT NULL,
  `mandat` varchar(50) NOT NULL,
  `nombre_visite` int(11) NOT NULL DEFAULT 1,
  `ecart_jours` int(11) NOT NULL DEFAULT 1,
  `etat` varchar(20) NOT NULL DEFAULT 'Actif'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Structure de la table `vue`
--

CREATE TABLE `vue` (
  `id` int(11) NOT NULL,
  `notification` int(11) NOT NULL,
  `user` int(11) NOT NULL,
  `lecture` tinyint(1) NOT NULL DEFAULT 0,
  `affichage` tinyint(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

-- --------------------------------------------------------

--
-- Structure de la table `website_proposition`
--

CREATE TABLE `website_proposition` (
  `code` varchar(100) NOT NULL,
  `intitule` varchar(200) NOT NULL,
  `prix1` varchar(100) NOT NULL,
  `prix2` varchar(100) NOT NULL,
  `nature` varchar(200) NOT NULL,
  `ville` varchar(100) NOT NULL,
  `quartier` varchar(100) NOT NULL,
  `adresse` varchar(200) NOT NULL,
  `nom_prenom` varchar(200) NOT NULL,
  `telephone` varchar(200) NOT NULL,
  `url` varchar(300) NOT NULL,
  `details` text NOT NULL,
  `etat` varchar(200) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

--
-- Index pour les tables déchargées
--

--
-- Index pour la table `achat_bien`
--
ALTER TABLE `achat_bien`
  ADD PRIMARY KEY (`achat_id`);

--
-- Index pour la table `action_locataire`
--
ALTER TABLE `action_locataire`
  ADD PRIMARY KEY (`id`);

--
-- Index pour la table `action_mandant`
--
ALTER TABLE `action_mandant`
  ADD PRIMARY KEY (`id`);

--
-- Index pour la table `album`
--
ALTER TABLE `album`
  ADD PRIMARY KEY (`id`);

--
-- Index pour la table `alerte`
--
ALTER TABLE `alerte`
  ADD PRIMARY KEY (`alerte_id`);

--
-- Index pour la table `alerte_amenagement_affichage`
--
ALTER TABLE `alerte_amenagement_affichage`
  ADD PRIMARY KEY (`matricule`);

--
-- Index pour la table `amenagement`
--
ALTER TABLE `amenagement`
  ADD PRIMARY KEY (`id`);

--
-- Index pour la table `amg_ouvrier`
--
ALTER TABLE `amg_ouvrier`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uk_amg_code` (`code_hash`),
  ADD KEY `idx_amg_tel` (`telephone`);

--
-- Index pour la table `amg_prise_en_main`
--
ALTER TABLE `amg_prise_en_main`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uk_amg_local_actif` (`local_actif`),
  ADD KEY `idx_amg_ouvrier` (`ouvrier_id`),
  ADD KEY `idx_amg_etat` (`etat`);

--
-- Index pour la table `amg_question`
--
ALTER TABLE `amg_question`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_amg_q` (`ouvrier_id`,`local`);

--
-- Index pour la table `amg_tentative`
--
ALTER TABLE `amg_tentative`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_amg_t` (`ip`,`type`,`date_heure`);

--
-- Index pour la table `annonce`
--
ALTER TABLE `annonce`
  ADD PRIMARY KEY (`annonce_id`);

--
-- Index pour la table `annuler_paiement`
--
ALTER TABLE `annuler_paiement`
  ADD PRIMARY KEY (`id`);

--
-- Index pour la table `archivage`
--
ALTER TABLE `archivage`
  ADD PRIMARY KEY (`archivage_id`);

--
-- Index pour la table `article_fournisseur`
--
ALTER TABLE `article_fournisseur`
  ADD PRIMARY KEY (`ref_article_fournisseur`);

--
-- Index pour la table `autorisation`
--
ALTER TABLE `autorisation`
  ADD PRIMARY KEY (`autorisation_id`);

--
-- Index pour la table `avancement_amenagement`
--
ALTER TABLE `avancement_amenagement`
  ADD PRIMARY KEY (`id`);

--
-- Index pour la table `bien_a_vendre`
--
ALTER TABLE `bien_a_vendre`
  ADD PRIMARY KEY (`id`);

--
-- Index pour la table `bilan_mandat`
--
ALTER TABLE `bilan_mandat`
  ADD PRIMARY KEY (`id`);

--
-- Index pour la table `caisse`
--
ALTER TABLE `caisse`
  ADD PRIMARY KEY (`code`),
  ADD UNIQUE KEY `libelle` (`libelle`);

--
-- Index pour la table `caisse_disponible`
--
ALTER TABLE `caisse_disponible`
  ADD PRIMARY KEY (`id_caisse`);

--
-- Index pour la table `caisse_gestionnaire`
--
ALTER TABLE `caisse_gestionnaire`
  ADD PRIMARY KEY (`id`);

--
-- Index pour la table `candidature`
--
ALTER TABLE `candidature`
  ADD PRIMARY KEY (`candidature_id`);

--
-- Index pour la table `categorie`
--
ALTER TABLE `categorie`
  ADD PRIMARY KEY (`code`);

--
-- Index pour la table `categorie_mandant`
--
ALTER TABLE `categorie_mandant`
  ADD PRIMARY KEY (`id`);

--
-- Index pour la table `caution`
--
ALTER TABLE `caution`
  ADD PRIMARY KEY (`code`),
  ADD UNIQUE KEY `libelle` (`libelle`);

--
-- Index pour la table `caution_locataire`
--
ALTER TABLE `caution_locataire`
  ADD PRIMARY KEY (`code`);

--
-- Index pour la table `charge_fixe`
--
ALTER TABLE `charge_fixe`
  ADD PRIMARY KEY (`charge_fixe_id`);

--
-- Index pour la table `charge_fixe_locataire`
--
ALTER TABLE `charge_fixe_locataire`
  ADD PRIMARY KEY (`id`);

--
-- Index pour la table `charge_locataire`
--
ALTER TABLE `charge_locataire`
  ADD PRIMARY KEY (`id_charge`);

--
-- Index pour la table `charge_mandant`
--
ALTER TABLE `charge_mandant`
  ADD PRIMARY KEY (`id_charge`);

--
-- Index pour la table `commande`
--
ALTER TABLE `commande`
  ADD PRIMARY KEY (`id_commande`);

--
-- Index pour la table `conditions`
--
ALTER TABLE `conditions`
  ADD PRIMARY KEY (`id_condition`);

--
-- Index pour la table `condition_mandat`
--
ALTER TABLE `condition_mandat`
  ADD PRIMARY KEY (`id`);

--
-- Index pour la table `contacter`
--
ALTER TABLE `contacter`
  ADD PRIMARY KEY (`contact_id`);

--
-- Index pour la table `contact_pro`
--
ALTER TABLE `contact_pro`
  ADD PRIMARY KEY (`id_contact`);

--
-- Index pour la table `contrat`
--
ALTER TABLE `contrat`
  ADD PRIMARY KEY (`numero`),
  ADD KEY `idx_contrat_locataire` (`locataire`),
  ADD KEY `wdbi_local_date_entree_0224564ba2b3` (`local`,`date_entree`),
  ADD KEY `wdbi_local_date_sortie_43bae5299e46` (`local`,`date_sortie`);

--
-- Index pour la table `coordonnee`
--
ALTER TABLE `coordonnee`
  ADD PRIMARY KEY (`coordonee_id`);

--
-- Index pour la table `critere_evaluation`
--
ALTER TABLE `critere_evaluation`
  ADD PRIMARY KEY (`critere_id`);

--
-- Index pour la table `critere_mandat`
--
ALTER TABLE `critere_mandat`
  ADD PRIMARY KEY (`id`);

--
-- Index pour la table `demande_caution`
--
ALTER TABLE `demande_caution`
  ADD PRIMARY KEY (`id`);

--
-- Index pour la table `demande_emplois`
--
ALTER TABLE `demande_emplois`
  ADD PRIMARY KEY (`id`);

--
-- Index pour la table `document_exiger`
--
ALTER TABLE `document_exiger`
  ADD PRIMARY KEY (`id_doc`);

--
-- Index pour la table `doucument_fournir`
--
ALTER TABLE `doucument_fournir`
  ADD PRIMARY KEY (`id_doc_fournie`),
  ADD UNIQUE KEY `uniq_reservation_document` (`reservation_client`,`libelle`);

--
-- Index pour la table `etat`
--
ALTER TABLE `etat`
  ADD PRIMARY KEY (`id_etat`);

--
-- Index pour la table `etat_lieu_libelle`
--
ALTER TABLE `etat_lieu_libelle`
  ADD PRIMARY KEY (`id`);

--
-- Index pour la table `facturations`
--
ALTER TABLE `facturations`
  ADD PRIMARY KEY (`numero_facture`);

--
-- Index pour la table `facturations_old`
--
ALTER TABLE `facturations_old`
  ADD PRIMARY KEY (`numero_facture`);

--
-- Index pour la table `facture`
--
ALTER TABLE `facture`
  ADD PRIMARY KEY (`numero`);

--
-- Index pour la table `facture_agent`
--
ALTER TABLE `facture_agent`
  ADD PRIMARY KEY (`numero_facture`);

--
-- Index pour la table `fin_bail`
--
ALTER TABLE `fin_bail`
  ADD PRIMARY KEY (`id`);

--
-- Index pour la table `fonction_recensee`
--
ALTER TABLE `fonction_recensee`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uniq_libelle` (`libelle`);

--
-- Index pour la table `fournisseurs`
--
ALTER TABLE `fournisseurs`
  ADD PRIMARY KEY (`fournisseur_id`);

--
-- Index pour la table `frais`
--
ALTER TABLE `frais`
  ADD PRIMARY KEY (`code`);

--
-- Index pour la table `gestion_adhesion`
--
ALTER TABLE `gestion_adhesion`
  ADD PRIMARY KEY (`code`);

--
-- Index pour la table `historique`
--
ALTER TABLE `historique`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_historique_user` (`user`),
  ADD KEY `idx_historique_reference` (`reference`),
  ADD KEY `idx_historique_date` (`date`);

--
-- Index pour la table `historique-contentieux`
--
ALTER TABLE `historique-contentieux`
  ADD PRIMARY KEY (`id`);

--
-- Index pour la table `historique_contrat`
--
ALTER TABLE `historique_contrat`
  ADD PRIMARY KEY (`id`);

--
-- Index pour la table `historique_evaluation`
--
ALTER TABLE `historique_evaluation`
  ADD PRIMARY KEY (`id`);

--
-- Index pour la table `historique_mise_demeure`
--
ALTER TABLE `historique_mise_demeure`
  ADD PRIMARY KEY (`id`);

--
-- Index pour la table `historique_visite_mandat`
--
ALTER TABLE `historique_visite_mandat`
  ADD PRIMARY KEY (`id`),
  ADD KEY `visite_mandat` (`visite_mandat`),
  ADD KEY `idx_mandat_etat` (`mandat`,`etat`),
  ADD KEY `idx_mandat_date` (`mandat`,`date_prevue`);

--
-- Index pour la table `info_client`
--
ALTER TABLE `info_client`
  ADD PRIMARY KEY (`id_client`);

--
-- Index pour la table `libelle_type_lieu`
--
ALTER TABLE `libelle_type_lieu`
  ADD PRIMARY KEY (`libelle_type_lieu_id`);

--
-- Index pour la table `local`
--
ALTER TABLE `local`
  ADD PRIMARY KEY (`code`),
  ADD KEY `wdbi_mandat_intitule_d8df5a46d595` (`mandat`,`intitule`);

--
-- Index pour la table `locataire`
--
ALTER TABLE `locataire`
  ADD PRIMARY KEY (`matricule`),
  ADD KEY `idx_locataire_matricule` (`matricule`);

--
-- Index pour la table `locataire_fichier`
--
ALTER TABLE `locataire_fichier`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_locataire` (`locataire`),
  ADD KEY `idx_local` (`local`),
  ADD KEY `idx_reservation` (`reservation`);

--
-- Index pour la table `loyer`
--
ALTER TABLE `loyer`
  ADD PRIMARY KEY (`numero`),
  ADD KEY `wdbi_contrat_mois_f3bb62fd202e` (`contrat`,`mois`);

--
-- Index pour la table `loyer_reechelonne`
--
ALTER TABLE `loyer_reechelonne`
  ADD PRIMARY KEY (`id_reechelonnement`),
  ADD KEY `idx_prog_loyer` (`loyer`,`etat`),
  ADD KEY `idx_prog_contrat` (`locataire`,`contrat`);

--
-- Index pour la table `loyer_souffrance`
--
ALTER TABLE `loyer_souffrance`
  ADD PRIMARY KEY (`id`);

--
-- Index pour la table `mandant`
--
ALTER TABLE `mandant`
  ADD PRIMARY KEY (`matricule`);

--
-- Index pour la table `mandant_gestionnaire`
--
ALTER TABLE `mandant_gestionnaire`
  ADD PRIMARY KEY (`id`);

--
-- Index pour la table `mandant_service`
--
ALTER TABLE `mandant_service`
  ADD PRIMARY KEY (`id`);

--
-- Index pour la table `mandant_tokens`
--
ALTER TABLE `mandant_tokens`
  ADD PRIMARY KEY (`token_id`);

--
-- Index pour la table `mandat`
--
ALTER TABLE `mandat`
  ADD PRIMARY KEY (`numero`);

--
-- Index pour la table `mandat_agent_amenagement`
--
ALTER TABLE `mandat_agent_amenagement`
  ADD PRIMARY KEY (`id`);

--
-- Index pour la table `media_bien`
--
ALTER TABLE `media_bien`
  ADD PRIMARY KEY (`id`);

--
-- Index pour la table `mode_reglement_mandant`
--
ALTER TABLE `mode_reglement_mandant`
  ADD PRIMARY KEY (`id`);

--
-- Index pour la table `mode_reglement_mandat`
--
ALTER TABLE `mode_reglement_mandat`
  ADD PRIMARY KEY (`id`);

--
-- Index pour la table `mouvement_caisse`
--
ALTER TABLE `mouvement_caisse`
  ADD PRIMARY KEY (`id`);

--
-- Index pour la table `notification-apk-mandant`
--
ALTER TABLE `notification-apk-mandant`
  ADD PRIMARY KEY (`id`);

--
-- Index pour la table `notifications`
--
ALTER TABLE `notifications`
  ADD PRIMARY KEY (`id`);

--
-- Index pour la table `notifications_app`
--
ALTER TABLE `notifications_app`
  ADD PRIMARY KEY (`id`);

--
-- Index pour la table `nouvelle_reclamation`
--
ALTER TABLE `nouvelle_reclamation`
  ADD PRIMARY KEY (`reclamation_id`);

--
-- Index pour la table `observation_reservation_site`
--
ALTER TABLE `observation_reservation_site`
  ADD PRIMARY KEY (`id`);

--
-- Index pour la table `offre_emploi`
--
ALTER TABLE `offre_emploi`
  ADD PRIMARY KEY (`id`);

--
-- Index pour la table `operations`
--
ALTER TABLE `operations`
  ADD PRIMARY KEY (`operation_id`);

--
-- Index pour la table `ouvrier`
--
ALTER TABLE `ouvrier`
  ADD PRIMARY KEY (`id_ouvrier`);

--
-- Index pour la table `paiement`
--
ALTER TABLE `paiement`
  ADD PRIMARY KEY (`id_paiement`),
  ADD KEY `wdbi_id_loyer_a613b75092a8` (`id_loyer`),
  ADD KEY `id_transaction` (`id_transaction`);

--
-- Index pour la table `paiement_charge_locataire`
--
ALTER TABLE `paiement_charge_locataire`
  ADD PRIMARY KEY (`id`);

--
-- Index pour la table `paiement_partiel`
--
ALTER TABLE `paiement_partiel`
  ADD PRIMARY KEY (`id`);

--
-- Index pour la table `partenaire`
--
ALTER TABLE `partenaire`
  ADD PRIMARY KEY (`id_partenaire`);

--
-- Index pour la table `penalite`
--
ALTER TABLE `penalite`
  ADD PRIMARY KEY (`penalite_id`);

--
-- Index pour la table `personne_contacter`
--
ALTER TABLE `personne_contacter`
  ADD PRIMARY KEY (`id`);

--
-- Index pour la table `photo_local`
--
ALTER TABLE `photo_local`
  ADD PRIMARY KEY (`id`);

--
-- Index pour la table `photo_mandat`
--
ALTER TABLE `photo_mandat`
  ADD PRIMARY KEY (`id`);

--
-- Index pour la table `preavis`
--
ALTER TABLE `preavis`
  ADD PRIMARY KEY (`id_preavis`),
  ADD KEY `wdbi_id_contrat_a81be983efd6` (`id_contrat`);

--
-- Index pour la table `prime`
--
ALTER TABLE `prime`
  ADD PRIMARY KEY (`id`);

--
-- Index pour la table `produit`
--
ALTER TABLE `produit`
  ADD PRIMARY KEY (`reference`);

--
-- Index pour la table `profession`
--
ALTER TABLE `profession`
  ADD PRIMARY KEY (`profession_id`);

--
-- Index pour la table `promo_local`
--
ALTER TABLE `promo_local`
  ADD PRIMARY KEY (`id`);

--
-- Index pour la table `proposition_bien`
--
ALTER TABLE `proposition_bien`
  ADD PRIMARY KEY (`id`);

--
-- Index pour la table `prospect`
--
ALTER TABLE `prospect`
  ADD PRIMARY KEY (`id_prospect`);

--
-- Index pour la table `publicite`
--
ALTER TABLE `publicite`
  ADD PRIMARY KEY (`id`);

--
-- Index pour la table `push_token`
--
ALTER TABLE `push_token`
  ADD PRIMARY KEY (`token_id`);

--
-- Index pour la table `questions`
--
ALTER TABLE `questions`
  ADD PRIMARY KEY (`id`);

--
-- Index pour la table `rapport_caisse`
--
ALTER TABLE `rapport_caisse`
  ADD PRIMARY KEY (`rapport_id`);

--
-- Index pour la table `rapport_loyer_soufrance`
--
ALTER TABLE `rapport_loyer_soufrance`
  ADD PRIMARY KEY (`id`);

--
-- Index pour la table `rapport_virement`
--
ALTER TABLE `rapport_virement`
  ADD PRIMARY KEY (`id`);

--
-- Index pour la table `rechagement`
--
ALTER TABLE `rechagement`
  ADD PRIMARY KEY (`rechargement_id`);

--
-- Index pour la table `reclamation`
--
ALTER TABLE `reclamation`
  ADD PRIMARY KEY (`id`);

--
-- Index pour la table `recu_loyer`
--
ALTER TABLE `recu_loyer`
  ADD PRIMARY KEY (`id`);

--
-- Index pour la table `report_loyer`
--
ALTER TABLE `report_loyer`
  ADD PRIMARY KEY (`report_id`);

--
-- Index pour la table `reservation`
--
ALTER TABLE `reservation`
  ADD PRIMARY KEY (`id`);

--
-- Index pour la table `reservation_client`
--
ALTER TABLE `reservation_client`
  ADD PRIMARY KEY (`numero`);

--
-- Index pour la table `service`
--
ALTER TABLE `service`
  ADD PRIMARY KEY (`service_id`);

--
-- Index pour la table `service_contencieux`
--
ALTER TABLE `service_contencieux`
  ADD PRIMARY KEY (`id`);

--
-- Index pour la table `service_locataire`
--
ALTER TABLE `service_locataire`
  ADD PRIMARY KEY (`id`);

--
-- Index pour la table `service_paiement`
--
ALTER TABLE `service_paiement`
  ADD PRIMARY KEY (`service_id`);

--
-- Index pour la table `sous_categorie`
--
ALTER TABLE `sous_categorie`
  ADD PRIMARY KEY (`id`);

--
-- Index pour la table `sous_categorie_mandat`
--
ALTER TABLE `sous_categorie_mandat`
  ADD PRIMARY KEY (`id`);

--
-- Index pour la table `transaction`
--
ALTER TABLE `transaction`
  ADD PRIMARY KEY (`numero`);

--
-- Index pour la table `type_article`
--
ALTER TABLE `type_article`
  ADD PRIMARY KEY (`id_type`);

--
-- Index pour la table `type_lieu`
--
ALTER TABLE `type_lieu`
  ADD PRIMARY KEY (`type_lieu_id`);

--
-- Index pour la table `type_reservation`
--
ALTER TABLE `type_reservation`
  ADD PRIMARY KEY (`id_reservation`);

--
-- Index pour la table `user_site`
--
ALTER TABLE `user_site`
  ADD PRIMARY KEY (`user_id`);

--
-- Index pour la table `utilisateur`
--
ALTER TABLE `utilisateur`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_utilisateur_matricule` (`matricule`);

--
-- Index pour la table `visites_pages`
--
ALTER TABLE `visites_pages`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_visitor_id` (`visitor_id`),
  ADD KEY `idx_date_visite` (`date_visite`),
  ADD KEY `idx_page` (`page`(191));

--
-- Index pour la table `visiteur`
--
ALTER TABLE `visiteur`
  ADD PRIMARY KEY (`id`);

--
-- Index pour la table `visiteurs`
--
ALTER TABLE `visiteurs`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_visitor_id` (`visitor_id`),
  ADD KEY `idx_ip` (`ip`),
  ADD KEY `idx_pays` (`pays`),
  ADD KEY `idx_ville` (`ville`),
  ADD KEY `idx_derniere_visite` (`derniere_visite`);

--
-- Index pour la table `visite_bien`
--
ALTER TABLE `visite_bien`
  ADD PRIMARY KEY (`id`);

--
-- Index pour la table `visite_client`
--
ALTER TABLE `visite_client`
  ADD PRIMARY KEY (`visite_id`);

--
-- Index pour la table `visite_mandat`
--
ALTER TABLE `visite_mandat`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `mandat` (`mandat`);

--
-- Index pour la table `vue`
--
ALTER TABLE `vue`
  ADD PRIMARY KEY (`id`);

--
-- Index pour la table `website_proposition`
--
ALTER TABLE `website_proposition`
  ADD PRIMARY KEY (`code`);

--
-- AUTO_INCREMENT pour les tables déchargées
--

--
-- AUTO_INCREMENT pour la table `action_locataire`
--
ALTER TABLE `action_locataire`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT pour la table `amg_ouvrier`
--
ALTER TABLE `amg_ouvrier`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT pour la table `amg_question`
--
ALTER TABLE `amg_question`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT pour la table `amg_tentative`
--
ALTER TABLE `amg_tentative`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT pour la table `caisse_gestionnaire`
--
ALTER TABLE `caisse_gestionnaire`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT pour la table `conditions`
--
ALTER TABLE `conditions`
  MODIFY `id_condition` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT pour la table `condition_mandat`
--
ALTER TABLE `condition_mandat`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT pour la table `coordonnee`
--
ALTER TABLE `coordonnee`
  MODIFY `coordonee_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT pour la table `critere_evaluation`
--
ALTER TABLE `critere_evaluation`
  MODIFY `critere_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT pour la table `critere_mandat`
--
ALTER TABLE `critere_mandat`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT pour la table `document_exiger`
--
ALTER TABLE `document_exiger`
  MODIFY `id_doc` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT pour la table `doucument_fournir`
--
ALTER TABLE `doucument_fournir`
  MODIFY `id_doc_fournie` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT pour la table `fonction_recensee`
--
ALTER TABLE `fonction_recensee`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT pour la table `historique`
--
ALTER TABLE `historique`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT pour la table `historique_evaluation`
--
ALTER TABLE `historique_evaluation`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT pour la table `historique_visite_mandat`
--
ALTER TABLE `historique_visite_mandat`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT pour la table `libelle_type_lieu`
--
ALTER TABLE `libelle_type_lieu`
  MODIFY `libelle_type_lieu_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT pour la table `locataire_fichier`
--
ALTER TABLE `locataire_fichier`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT pour la table `media_bien`
--
ALTER TABLE `media_bien`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT pour la table `observation_reservation_site`
--
ALTER TABLE `observation_reservation_site`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT pour la table `promo_local`
--
ALTER TABLE `promo_local`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT pour la table `questions`
--
ALTER TABLE `questions`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT pour la table `sous_categorie_mandat`
--
ALTER TABLE `sous_categorie_mandat`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT pour la table `type_lieu`
--
ALTER TABLE `type_lieu`
  MODIFY `type_lieu_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT pour la table `visites_pages`
--
ALTER TABLE `visites_pages`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT pour la table `visiteur`
--
ALTER TABLE `visiteur`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT pour la table `visiteurs`
--
ALTER TABLE `visiteurs`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;

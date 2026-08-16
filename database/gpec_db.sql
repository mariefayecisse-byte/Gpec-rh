SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

CREATE DATABASE IF NOT EXISTS gpec_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE gpec_db;

-- ============================================================
-- 1. ROLES (pas de FK, table racine)
-- ============================================================
DROP TABLE IF EXISTS `roles`;
CREATE TABLE `roles` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `nom` VARCHAR(50) NOT NULL,
  `description` TEXT,
  `permissions_json` JSON,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- 2. UTILISATEURS (FK vers roles)
-- ============================================================
DROP TABLE IF EXISTS `utilisateurs`;
CREATE TABLE `utilisateurs` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `role_id` INT NOT NULL,
  `email` VARCHAR(255) UNIQUE NOT NULL,
  `password_hash` VARCHAR(255) NOT NULL,
  `nom` VARCHAR(100) NOT NULL,
  `prenom` VARCHAR(100) NOT NULL,
  `actif` TINYINT(1) DEFAULT 1,
  `derniere_connexion` DATETIME,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`role_id`) REFERENCES `roles`(`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- 3. CATEGORIES DE COMPETENCES (FK vers elle-meme - parent_id)
-- ============================================================
DROP TABLE IF EXISTS `categories_competences`;
CREATE TABLE `categories_competences` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `parent_id` INT DEFAULT NULL,
  `nom` VARCHAR(150) NOT NULL,
  `description` TEXT,
  `niveau` INT DEFAULT 1,
  FOREIGN KEY (`parent_id`) REFERENCES `categories_competences`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- 4. COMPETENCES (FK vers categories_competences)
-- ============================================================
DROP TABLE IF EXISTS `competences`;
CREATE TABLE `competences` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `categorie_id` INT,
  `code` VARCHAR(50) UNIQUE,
  `nom` VARCHAR(200) NOT NULL,
  `description` TEXT,
  `echelle_max` INT DEFAULT 5,
  `critique` TINYINT(1) DEFAULT 0,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`categorie_id`) REFERENCES `categories_competences`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- 5. POSTES (pas de FK)
-- ============================================================
DROP TABLE IF EXISTS `postes`;
CREATE TABLE `postes` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `titre` VARCHAR(200) NOT NULL,
  `departement` VARCHAR(100),
  `description` TEXT,
  `niveau_critique` INT DEFAULT 1,
  `actif` TINYINT(1) DEFAULT 1,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- 6. COMPETENCES REQUISES (FK vers postes + competences)
-- ============================================================
DROP TABLE IF EXISTS `competences_requises`;
CREATE TABLE `competences_requises` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `poste_id` INT NOT NULL,
  `competence_id` INT NOT NULL,
  `niveau_requis` INT NOT NULL,
  `obligatoire` TINYINT(1) DEFAULT 1,
  FOREIGN KEY (`poste_id`) REFERENCES `postes`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`competence_id`) REFERENCES `competences`(`id`) ON DELETE CASCADE,
  UNIQUE KEY `unique_poste_competence` (`poste_id`, `competence_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- 7. COLLABORATEURS (FK vers utilisateurs + postes)
-- ============================================================
DROP TABLE IF EXISTS `collaborateurs`;
CREATE TABLE `collaborateurs` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `utilisateur_id` INT DEFAULT NULL,
  `poste_id` INT,
  `matricule` VARCHAR(50) UNIQUE,
  `nom` VARCHAR(100) NOT NULL,
  `prenom` VARCHAR(100) NOT NULL,
  `email` VARCHAR(255),
  `telephone` VARCHAR(20),
  `date_embauche` DATE,
  `date_naissance` DATE,
  `statut` ENUM('actif', 'conge', 'formation', 'depart') DEFAULT 'actif',
  `actif` TINYINT(1) DEFAULT 1,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`utilisateur_id`) REFERENCES `utilisateurs`(`id`) ON DELETE SET NULL,
  FOREIGN KEY (`poste_id`) REFERENCES `postes`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- 8. EVALUATIONS (FK vers collaborateurs + competences + utilisateurs)
-- ============================================================
DROP TABLE IF EXISTS `evaluations`;
CREATE TABLE `evaluations` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `collaborateur_id` INT NOT NULL,
  `competence_id` INT NOT NULL,
  `evaluateur_id` INT NOT NULL,
  `type_evaluation` ENUM('auto', 'manager', '360') DEFAULT 'manager',
  `niveau_obtenu` INT NOT NULL,
  `date_evaluation` DATE NOT NULL,
  `commentaire` TEXT,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`collaborateur_id`) REFERENCES `collaborateurs`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`competence_id`) REFERENCES `competences`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`evaluateur_id`) REFERENCES `utilisateurs`(`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- 9. PLANS DE FORMATION (FK vers utilisateurs)
-- ============================================================
DROP TABLE IF EXISTS `plans_formation`;
CREATE TABLE `plans_formation` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `titre` VARCHAR(255) NOT NULL,
  `description` TEXT,
  `date_debut` DATE,
  `date_fin` DATE,
  `budget_total` DECIMAL(12,2) DEFAULT 0,
  `statut` ENUM('brouillon', 'valide', 'en_cours', 'termine', 'annule') DEFAULT 'brouillon',
  `created_by` INT,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`created_by`) REFERENCES `utilisateurs`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- 10. ACTIONS DE FORMATION (FK vers plans_formation + collaborateurs + competences)
-- ============================================================
DROP TABLE IF EXISTS `actions_formation`;
CREATE TABLE `actions_formation` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `plan_id` INT NOT NULL,
  `collaborateur_id` INT NOT NULL,
  `competence_cible_id` INT,
  `intitule` VARCHAR(255) NOT NULL,
  `type_action` ENUM('elearning', 'presentiel', 'coaching', 'certification') DEFAULT 'presentiel',
  `cout` DECIMAL(10,2) DEFAULT 0,
  `duree_heures` INT DEFAULT 0,
  `statut` ENUM('planifie', 'en_cours', 'termine', 'annule') DEFAULT 'planifie',
  `date_debut` DATE,
  `date_fin` DATE,
  `niveau_avant` INT,
  `niveau_apres` INT,
  `roi_estime` DECIMAL(5,2),
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`plan_id`) REFERENCES `plans_formation`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`collaborateur_id`) REFERENCES `collaborateurs`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`competence_cible_id`) REFERENCES `competences`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- 11. SUCCESSIONS (FK vers postes + collaborateurs)
-- ============================================================
DROP TABLE IF EXISTS `successions`;
CREATE TABLE `successions` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `poste_critique_id` INT NOT NULL,
  `collaborateur_potentiel_id` INT NOT NULL,
  `niveau_preparation` INT DEFAULT 1,
  `statut` ENUM('identifie', 'en_preparation', 'pret', 'nomme') DEFAULT 'identifie',
  `date_previsionnelle` DATE,
  `commentaire` TEXT,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`poste_critique_id`) REFERENCES `postes`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`collaborateur_potentiel_id`) REFERENCES `collaborateurs`(`id`) ON DELETE CASCADE,
  UNIQUE KEY `unique_succession` (`poste_critique_id`, `collaborateur_potentiel_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- 12. AUDIT_LOG (FK vers utilisateurs) - DERNIERE car depend de utilisateurs
-- ============================================================
DROP TABLE IF EXISTS `audit_log`;
CREATE TABLE `audit_log` (
  `id` BIGINT AUTO_INCREMENT PRIMARY KEY,
  `utilisateur_id` INT,
  `action` VARCHAR(50) NOT NULL,
  `table_concernee` VARCHAR(50),
  `id_enregistrement` INT,
  `details` JSON,
  `ip_address` VARCHAR(45),
  `user_agent` VARCHAR(255),
  `date_action` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`utilisateur_id`) REFERENCES `utilisateurs`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

SET FOREIGN_KEY_CHECKS = 1;

-- ============================================================
-- DONNEES DE DEMONSTRATION
-- ============================================================
INSERT INTO `roles` (`nom`, `description`, `permissions_json`) VALUES
('administrateur', 'Acces total', '["*"]'),
('manager', 'Gestion equipe et evaluations', '["collaborateurs_voir", "evaluations_crud", "formations_voir", "dashboard_voir"]'),
('utilisateur_standard', 'Auto-evaluation et consultation', '["profil_voir", "auto_evaluation", "plan_developpement_voir"]');

INSERT INTO `utilisateurs` (`role_id`, `email`, `password_hash`, `nom`, `prenom`) VALUES
(1, 'admin@rh.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'DUPONT', 'Alice'),
(2, 'manager@rh.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'MARTIN', 'Bob'),
(3, 'user@rh.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'BERNARD', 'Charlie');

INSERT INTO `categories_competences` (`nom`, `description`, `niveau`) VALUES
('Management', 'Competences de direction', 1),
('Technique', 'Savoir-faire metier', 1),
('Digital', 'Outils numeriques', 1);

INSERT INTO `competences` (`categorie_id`, `code`, `nom`, `description`, `critique`) VALUES
(1, 'COMP-001', 'Pilotage d equipe', 'Capacite a animer et motiver une equipe', 1),
(2, 'COMP-002', 'Redaction de bilans', 'Etablir les bilans annuels selon les normes', 1),
(3, 'COMP-003', 'Maitrise Excel avance', 'Tableaux croises dynamiques, macros', 0);

INSERT INTO `postes` (`titre`, `departement`, `description`, `niveau_critique`) VALUES
('Directeur Financier', 'Finance', 'Supervise l ensemble de la comptabilite', 5),
('Chef de projet RH', 'Ressources Humaines', 'Gere les projets GPEC et recrutement', 4),
('Comptable Senior', 'Finance', 'Cloture mensuelle et annuelle', 3);

INSERT INTO `competences_requises` (`poste_id`, `competence_id`, `niveau_requis`, `obligatoire`) VALUES
(1, 2, 5, 1), (1, 1, 4, 1), (2, 1, 5, 1), (3, 2, 4, 1);

INSERT INTO `collaborateurs` (`utilisateur_id`, `poste_id`, `matricule`, `nom`, `prenom`, `email`, `date_embauche`, `statut`) VALUES
(2, 2, 'M001', 'MARTIN', 'Bob', 'manager@rh.com', '2018-03-15', 'actif'),
(NULL, 3, 'C002', 'PETIT', 'David', 'd.petit@entreprise.com', '2020-06-01', 'actif'),
(NULL, 1, 'C003', 'ROBERT', 'Eva', 'e.robert@entreprise.com', '2015-01-10', 'actif');

INSERT INTO `evaluations` (`collaborateur_id`, `competence_id`, `evaluateur_id`, `type_evaluation`, `niveau_obtenu`, `date_evaluation`, `commentaire`) VALUES
(1, 1, 2, 'manager', 4, '2026-06-15', 'Bonne progression sur l animation'),
(2, 2, 2, 'manager', 3, '2026-06-15', 'Doit progresser sur les normes IFRS'),
(3, 2, 2, 'manager', 5, '2026-06-15', 'Expertise confirmee');

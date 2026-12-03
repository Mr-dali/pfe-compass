# PFE Compass - Cahier des charges et audit MVP

## Source de vérité

PFE Compass pilote le cycle complet d'un Projet de Fin d'Études : offre, candidature, convention, jalons,
livrables, score de risque, soutenance et notifications. Un seul établissement est pris en charge.

## Rôles

- `ROLE_STUDENT` : étudiant, dossier personnel uniquement.
- `ROLE_ACADEMIC_SUPERVISOR` : encadrement académique, suivi et évaluation de ses étudiants.
- `ROLE_COMPANY_SUPERVISOR` : gestion de ses offres, candidatures et conventions de son entreprise.
- `ROLE_ADMINISTRATION` : responsable de filière, validation finale, salles, jurys et planning.
- `ROLE_ADMIN` : administration technique des comptes et données.

## Besoins MVP

BF-01 Inscription étudiant avec vérification e-mail
BF-02 Connexion
BF-04 Gestion des utilisateurs par l'administrateur
BF-06 Publier une offre
BF-07 Consulter et filtrer les offres
BF-08 Candidater, sans stage actif
BF-09 Accepter/refuser une candidature et créer le stage en attente de convention
BF-11 Créer et soumettre une convention
BF-12 Validation de convention en trois niveaux
BF-13 Demande de correction retournant la convention en DRAFT
BF-15 Définir les jalons
BF-16 Déposer un livrable
BF-17 Évaluer un jalon
BF-20 Calcul nocturne du risque
BF-21 Explication des facteurs de risque
BF-22 Alerte au passage au niveau ÉLEVÉ
BF-24 Déclarer les disponibilités
BF-25 Gérer les salles
BF-26 Composer les jurys
BF-27 Générer le planning
BF-29 Publier le planning
BF-31 Tableau de bord par rôle
BF-33 Notifications internes et e-mail

## Workflows

Convention : `DRAFT -> SUBMITTED -> COMPANY_APPROVED -> ACADEMIC_APPROVED -> VALIDATED`; correction vers
`DRAFT`; annulation depuis `DRAFT` ou `SUBMITTED`. Chaque décision doit être tracée.

Milestone : `PLANNED -> OPEN -> SUBMITTED -> VALIDATED` ou `REVISION_REQUESTED -> SUBMITTED`;
`OPEN -> OVERDUE -> SUBMITTED`.

Defense : `TO_PLAN -> PLANNED -> PUBLISHED <-> RESCHEDULED`; `PUBLISHED` et `RESCHEDULED` peuvent passer à `COMPLETED`.

Offer : `DRAFT, PUBLISHED, CLOSED, ARCHIVED`.

Application : `SUBMITTED, ACCEPTED, REJECTED, WITHDRAWN`.

## Tableau de conformité Phase 0

| BF | Statut | Preuve | Écart |
|---|---|---|---|
| BF-01 | Partiel | `src/Controller/RegistrationController.php`, `src/Form/RegistrationFormType.php`, `src/Security/UserChecker.php`, `src/Security/EmailVerifier.php` | Vérification présente, à confirmer fonctionnellement; flux et tests à valider. |
| BF-02 | Complet | `config/packages/security.yaml`, `src/Security/UserChecker.php` | Login throttling, mot de passe haché, compte actif/vérifié. |
| BF-04 | Complet | `src/Controller/AdminUserController.php`, `src/Controller/StudentController.php`, `src/Controller/AcademicSupervisorController.php`, `src/Controller/CompanySupervisorController.php` | CRUD de comptes présent; Voters propres aux ressources absents. |
| BF-06 | Cassé | `src/Controller/OfferController.php`, `src/Entity/Offer.php` | Publication administrateur uniquement; l'encadrant entreprise ne gère pas ses offres. Statuts anglais, pas de workflow Offre. |
| BF-07 | Partiel | `src/Controller/OfferController.php`, templates `templates/offer/` | Consultation présente; filtres métier incomplets. |
| BF-08 | Partiel | `src/Controller/OfferController.php`, `src/Controller/ApplicationController.php`, `src/Entity/Application.php` | Candidature présente; contrainte stage actif, unicité étudiant/offre et enum non implémentées. |
| BF-09 | Partiel | `src/Controller/ApplicationController.php` | Acceptation/refus présents mais aucune création de `Internship` ni passage en attente de convention. |
| BF-11 | Partiel | `src/Controller/ConventionController.php`, `src/Entity/Convention.php`, `src/Form/ConventionType.php` | Convention présente, mais soumission directe incomplète et modèle sans validations tracées centralisées. |
| BF-12 | Partiel | `config/packages/workflow.yaml`, `src/Controller/ConventionController.php` | Workflow multi-niveaux present; rôles en partie codés, étapes finales à aligner sur la SPEC et sans Voters. |
| BF-13 | Partiel | `config/packages/workflow.yaml`, `src/Controller/ConventionController.php` | Commentaire disponible sur certains rejets, mais correction obligatoire, retour DRAFT et annulation non complets. |
| BF-15 | Partiel | `src/Entity/Milestone.php`, `src/Form/MilestoneType.php`, `src/Controller/MilestoneController.php` | CRUD présent; états et 4 types standards à aligner sur le workflow. |
| BF-16 | Cassé | `src/Controller/MilestoneController.php`, `src/Form/DeliverableType.php`, `src/Entity/Deliverable.php` | Stockage actuel dans `public/uploads/deliverables/`, dépôt limité à l'admin, pas de contrôleur de téléchargement ni nom aléatoire sécurisé. |
| BF-17 | Cassé | `src/Controller/MilestoneController.php` | Évaluation codée dans l'interface admin/livrable, pas de périmètre étudiant/encadrants ni de workflow jalon. |
| BF-20 | Partiel | `src/Service/RiskCalculator.php`, `src/Entity/RiskRule.php`, `src/Entity/RiskSnapshot.php` | Pondérations documentées désormais configurables et chaque recalcul historisé; commande quotidienne disponible. Les commentaires métier/journal restent hors modèle. |
| BF-21 | Partiel | `src/Entity/RiskScore.php`, `src/Entity/RiskSnapshot.php`, `templates/risk_score/` | Facteurs et instantanés affichés avec périmètre existant; les autres journaux et commentaires restent à intégrer. |
| BF-22 | Absent | Pas de service ni de règle de notification de seuil trouvé | Aucune alerte unique au passage ÉLEVÉ. |
| BF-24 | Complet | `src/Entity/DefenseAvailability.php`, `src/Controller/DefenseController.php` | Chaque acteur du jury déclare et supprime ses disponibilités; administration peut gérer l’ensemble. Les dates passées et plages invalides sont refusées. |
| BF-25 | Complet | `src/Entity/DefenseRoom.php`, `src/Controller/DefenseController.php` | CRUD salles présent. |
| BF-26 | Partiel | `src/Controller/DefenseController.php`, `src/Entity/DefenseEntity.php`, `src/Entity/JuryAssignment.php` | Les rôles du jury sont persistés et modifiables avant publication; le planificateur affecte les encadrants connus. Président/rapporteur/examinateur restent à attribuer par l'administration. |
| BF-27 | Complet | `src/Service/DefenseScheduler.php`, `src/Controller/DefenseController.php` | Planification par créneaux communs de 15 minutes; capacité minimale de salle et conflits de salle/jury vérifiés contre le planning enregistré et les nouvelles affectations. |
| BF-29 | Complet | `config/packages/workflow.yaml`, `src/Controller/DefenseController.php` | Publication explicite, transitions de replanification/fin, notifications aux participants et interdiction de supprimer une soutenance publiée. |
| BF-31 | Complet | `src/Controller/HomeController.php`, `templates/home/index.html.twig` | Statistiques globales réservées à l’administration; vues étudiant, académique et entreprise limitées à leur périmètre, avec indicateurs et liens d’action. |
| BF-33 | Complet | `src/Service/NotificationService.php`, `src/Entity/Notification.php`, `src/Controller/NotificationController.php` | Notifications internes et courriels; boîte récente dans la navigation, marquage lu protégé par CSRF et livraison via le transport Mailer/Messenger configuré. |

## Écarts du modèle de données

Entités absentes ou non couvrantes après l'intégration de la migration `Version20261204130000` :

- `Skill`, `StudentSkill`, `OfferSkill`
- `Comment`, `JournalEntry`
- `Availability` académique indépendante
- `AuditLog`

Entités présentes hors nomenclature ou à adapter : `PfeSubject` au lieu de l'entité cursus stage centrale,
`Convention` au lieu de `Agreement`, `DefenseEntity` au lieu de `Defense`, `DefenseRoom` au lieu de `Room`,
`RiskScore` comme score courant, complété par des instantanés immuables `RiskSnapshot`.

La migration ajoute les cinq règles de risque avec les poids documentés (30/25/20/15/10), les rend
configurables dans l'interface d'administration et conserve un instantané à chaque recalcul. Elle crée
également les affectations `JuryAssignment` avec unicité par défense/rôle et défense/membre, et
préremplit les rôles d'encadrant académique/entreprise depuis le type de compte.
Les inscriptions historiques de l'étudiant-candidat à `defense_jury` restent dans l'ancienne table et ne
sont pas converties en rôle de jury. L'ancienne table entière est conservée comme archive non utilisée
pour ne supprimer aucune ligne. Si un autre type de compte ou plusieurs membres imposent une
affectation ambiguë, la migration s'arrête avec les identifiants concernés; il faut établir un mapping
manuel avant de la relancer. La migration n'a pas été appliquée à une base dans le cadre de ce travail.

Le modèle actuel utilise des chaînes pour les statuts au lieu d'enums PHP. Les contraintes UNIQUE
étudiant+offre, entreprise+salle/creneau, défense+rôle et stage+période ne sont pas vérifiées dans cette
audit comme entièrement disponibles.

## Failles de sécurité repérées

- Certains Voters métier restent à compléter (`InternshipVoter`, `AgreementVoter`); `OfferVoter`, `MilestoneVoter` et `DefenseVoter` sont présents.
- Certaines actions font des vérifications manuelles, mais plusieurs pages contrôlent surtout un rôle.
- Les entités concernant l'étudiant ou les encadrants sont parfois manipulables sans filtre exact dans le périmètre.
- Les livrables sont stockés sous `public/` et sont directement accessibles.
- L'upload manque de nom aléatoire centralisé hors de `public/`, de journalisation et de téléchargement protégé.
- Aucun `AuditLog` identifié.
- Les règles CSRF existantes sur plusieurs opérations POST sont positives, mais doivent être vérifiées sur tous les POST du périmètre.

## Qualité et tests

- Des tests PHPUnit couvrent les workflows d'offres, conventions, jalons, livrables, risques, soutenances et notifications.
- Aucun workflow de CI GitHub Actions identifié.
- La commande `app:risk:recalculate` existe et doit être planifiée quotidiennement en environnement d'exploitation.

## Plan proposé

1. B Offres et candidatures
2. C Convention et workflow à trois niveaux
3. D Jalons et livrables
4. E Moteur de risque
5. F Soutenances
6. G Tableaux de bord et notifications

Chaque phase nécessite une branche `feature/...`, migrations, entités/services/repositories, Voters,
CSRF, formulaires, fixtures en mode `--append`, tests PHPUnit et commandes d'audit vertes.

## Phase B - Offres et candidatures

Implémentation réalisée sur la branche `feature/agent-work` :

- BF-06 : le superviseur d'entreprise gère uniquement les offres de son entreprise; les statuts sont des
  enums et les offres archivées sont conservées via `deletedAt`.
- BF-07 : les étudiants voient uniquement les offres publiées et peuvent rechercher par titre,
  description, entreprise, secteur ou lieu.
- BF-08 : candidature avec formulaire validé et CSRF; doublon étudiant/offre bloqué par contrainte
  unique, candidature refusée lorsqu'un stage est actif ou à risque.
- BF-09 : décision limitée au superviseur propriétaire; l'acceptation crée un stage
  `AWAITING_AGREEMENT` dans la période active et refuse un second stage de la même période.
- Périodes : l'administration peut créer/modifier/supprimer des périodes et en désigner une active.
  Une période utilisée par des stages ne peut pas être supprimée.
- Voters : `OfferVoter` protège l'accès aux offres et `ApplicationVoter` limite les décisions aux
  candidatures de l'entreprise du superviseur.
- Fixtures de démonstration rendues idempotentes pour `doctrine:fixtures:load --append`.

Fichiers principaux : `src/Entity/AcademicPeriod.php`, `src/Entity/Internship.php`,
`src/Enum/OfferStatus.php`, `src/Enum/ApplicationStatus.php`, `src/Enum/InternshipStatus.php`,
`src/Controller/AcademicPeriodController.php`, `src/Controller/OfferController.php`,
`src/Controller/ApplicationController.php`, `src/Service/ApplicationWorkflow.php`,
`src/Security/OfferVoter.php`, `src/Security/ApplicationVoter.php` et
`src/Migrations/Version20261203204506.php`.

La contrainte Composer est alignée sur PHP `>=8.2` dans `composer.json` et `composer.lock`;
aucune dépendance n'a été modifiée. La commande Composer a signalé 39 avis de sécurité sur
15 dépendances; leur examen et une éventuelle mise à niveau sont hors de la phase B.

La création effective d'une convention après acceptation, les contrôles d'appartenance de stage et
l'activation du workflow de convention sont traités en phase C.

### Vérifications phase B

- `php bin/console lint:container` : OK.
- `php bin/console lint:twig templates` : 78 fichiers valides.
- `php bin/console doctrine:schema:validate` : mappings corrects, schéma synchronisé.
- `php bin/console doctrine:migrations:status` : 9 migrations exécutées, aucune en attente.
- `php bin/console doctrine:schema:update --dump-sql` : aucune mise à jour en attente.
- `php vendor/bin/phpunit` : 7 tests, 25 assertions, OK.
- `php bin/console doctrine:fixtures:load --append --no-interaction` : fixtures chargées sans purge.
- `composer check-platform-reqs` : PHP 8.2 et extensions requises vérifiés.

## Phase C - Convention et workflow à trois niveaux

- BF-11 : l'étudiant crée et modifie uniquement le brouillon de convention associé à son stage en
  attente; les données étudiant/entreprise ne sont pas éditables depuis le formulaire. La soumission
  est protégée par CSRF et appartient au propriétaire du stage.
- BF-12 : validations séquentielles par le superviseur de l'entreprise, l'encadrant académique assigné,
  puis `ROLE_ADMINISTRATION`. La validation finale fait passer le stage à `ACTIVE`.
- BF-13 : l'étudiant peut annuler une convention en `DRAFT` ou `SUBMITTED`; les réviseurs peuvent
  demander une correction obligatoire par commentaire, ce qui retourne la convention à `DRAFT`.
- Les transitions, acteurs, états avant/après, commentaires et horodatages sont conservés dans
  `AgreementValidation`. L'historique est visible aux acteurs autorisés; les conventions associées à
  un stage ou à un historique ne sont pas supprimables via l'interface d'administration.
- Le superviseur d'entreprise est limité aux conventions de son entreprise; l'encadrant académique
  est limité à celui assigné au dossier PFE actif/proposé de l'étudiant.
- La migration `Version20261203205433` lie chaque convention à un stage et crée l'historique; les
  anciens statuts de workflow sont convertis vers les états actuels.

### Vérifications phase C

- PHPUnit : 15 tests, 57 assertions, OK.
- `lint:container` : OK.
- `lint:twig templates` : 81 fichiers valides.
- `doctrine:schema:validate` : mappings corrects et base synchronisée après migration.
- `doctrine:migrations:status` : 10 migrations exécutées, aucune en attente.

## Phase D - Jalons et livrables

- BF-15 : les jalons utilisent les catégories Revue de littérature, Conception, Implémentation et
  Rapport final, avec un workflow `PLANNED -> OPEN -> SUBMITTED -> VALIDATED`, des retours
  `REVISION_REQUESTED` et l'état `OVERDUE`. Les étudiants, encadrants et administrateurs ne voient ou
  ne modifient que les sujets de leur périmètre.
- BF-16 : l'étudiant dépose une nouvelle version sur un jalon ouvert, en retard ou renvoyé pour
  correction. Les fichiers sont renommés aléatoirement et stockés sous `var/uploads/deliverables`;
  le téléchargement passe par un contrôleur autorisé, jamais par un lien public direct.
- BF-17 : les encadrants académique et entreprise assignés peuvent évaluer un livrable soumis,
  attribuer une note facultative et valider ou demander une correction. Une correction exige un
  commentaire et ouvre une nouvelle version au prochain dépôt.
- La migration `Version20261203210418` convertit les anciens statuts et catégories, assigne des
  versions ordonnées avant d'ajouter la contrainte unique jalon/version et ajoute les métadonnées
  d'évaluation. Les anciens fichiers publics éventuels doivent être déplacés avec
  `app:deliverables:secure-legacy-files`.
- La commande `app:milestones:mark-overdue` doit être planifiée quotidiennement par le planificateur
  de l'environnement de déploiement; aucune planification système n'est créée par l'application.

### Vérifications phase D

- PHPUnit : 22 tests, 80 assertions, OK.
- `lint:container` : OK.
- `lint:twig templates` : 81 fichiers valides.
- `doctrine:schema:validate` : mappings corrects et schéma synchronisé après migration.
- `doctrine:schema:update --dump-sql` : aucune mise à jour en attente.
- `app:milestones:mark-overdue` : exécutée; aucun jalon ouvert en retard dans la base locale.
- `app:deliverables:secure-legacy-files` : exécutée; aucun ancien fichier public dans la base locale.

## Phase E - Moteur de risque

- BF-20 : le recalcul porte sur le PFE actif de chaque étudiant (`Approved` ou `In Progress`) et
  conserve les cinq pondérations documentées : retards (30 %), inactivité (25 %), corrections
  demandées (20 %), livrables manquants (15 %) et retours d’évaluation non traités (10 %).
  `app:risk:recalculate` permet le recalcul global et doit être planifiée quotidiennement.
- Les recalculs mettent à jour le score existant d’un même étudiant/PFE; l’absence de PFE actif
  réutilise le score sans sujet au lieu de créer un doublon à chaque exécution.
- BF-21 : les explications des facteurs restent visibles sur le détail. Un retour avec demande de
  correction n’est considéré comme non traité que jusqu’au dépôt d’une version ultérieure.
  Les étudiants voient uniquement leurs scores, les encadrants académiques ceux de leurs étudiants
  assignés; l’administration et l’administrateur technique conservent la vue globale.
- BF-22 : une notification interne est créée lors du passage de `Low`/`Medium` vers `High`/`Critical`.
  La mise à jour du score et l’alerte sont transactionnelles; les recalculs suivants ne répètent pas
  l’alerte tant que le score reste à risque.
- Le filtre de niveau et le seuil minimum du tableau sont appliqués aux résultats. Le calcul manuel
  reste protégé par CSRF et réservé à l’administration.
- Les poids et l'activation des cinq règles se configurent sous `/risks/rules`. Un `RiskSnapshot`
  conserve le score, les facteurs/poids utilisés, le PFE et l'heure; les scores courants préexistants
  sont repris comme instantanés initiaux par la migration.

### Vérifications phase E

- PHPUnit : 25 tests, 117 assertions, OK.
- `lint:container` et `lint:twig templates` : OK.
- Les pages de risque sont routées sous `/risks`, hors du préfixe `/admin` afin que le contrôle
  d’accès par ressource puisse autoriser étudiants et encadrants sans ouvrir l’administration globale.

## Phase G - Tableaux de bord et notifications

- BF-31 : les compteurs globaux sont réservés aux rôles d'administration et d'administrateur technique.
  Les tableaux étudiant, encadrant académique et encadrant entreprise exposent uniquement leurs propres
  sujets, candidatures, jalons, risques, conventions, livrables et projets, avec des liens vers les actions associées.
- Le tableau de l'administration met en avant la file de conventions à valider et les liens de gestion;
  le taux d'activation utilise le nombre réel de comptes actifs.
- BF-33 : chaque notification métier reste enregistrée dans la boîte de réception et déclenche aussi
  un courriel via la configuration Mailer existante. Les courriels sont routés vers Messenger `async`;
  l'environnement d'exploitation doit exécuter un worker, par exemple `messenger:consume async`.
- La navigation charge les cinq notifications récentes et le compteur non lu. Le marquage individuel
  ou global exige une requête POST et un jeton CSRF; chaque utilisateur n'accède qu'à ses propres notifications.

## Intégrations restantes du modèle (mise à jour)

- BF-26 : `JuryAssignment` propose président, rapporteur, examinateur, encadrant académique et encadrant
  entreprise. L'administration peut modifier le jury planifié avant publication; les membres existants
  avec un sous-type académique/entreprise sont inférés automatiquement.
- Les compétences, commentaires métier/journal PFE, disponibilité académique indépendante et journal
  d'audit ne sont pas intégrés à des workflows et restent à implémenter. Aucun placeholder n'a été ajouté.

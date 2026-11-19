---
sessionId: session-261119-194928-16il
---

# Requirements

### Overview
The PFE Compass app has entities and read-only list/show pages but is missing the ability to **create, edit, and delete** any entity. The database also hasn't been set up (migrations not run, fixtures not loaded). This plan adds full CRUD operations for all 5 entity types and sets up the database.

### Scope
**In Scope:**
- Set up the database (migrations + fixtures) so the app can run
- Create missing Doctrine repositories (Student, AcademicSupervisor, Company, CompanySupervisor, Track)
- Add CRUD (create, edit, delete) for: Track, Company, AcademicSupervisor, CompanySupervisor, Student
- Create Symfony Form types for each entity
- Add controller actions (new, create, edit, delete) with CSRF protection
- Create styled Twig templates (form pages, confirm delete) matching the existing design
- Update list pages with "Ajouter", "Modifier", and "Supprimer" action buttons

**Out of Scope:**
- PFE/Subject entity (to be done in a future phase)
- Supervisor-to-student assignment logic
- File uploads, reports, or advanced features

# Technical Design

### Current Implementation
- **Entities**: `User` (abstract, STI inheritance), `Student`, `AcademicSupervisor`, `CompanySupervisor`, `StaffUser`, `Company`, `Track`
- **Controllers**: Read-only list/show pages exist in `StudentController`, `AcademicSupervisorController`, `CompanyController`, `CompanySupervisorController`, `TrackController`
- **Repositories**: Only `UserRepository` exists; controllers reference missing repos (StudentRepository, etc.)
- **Forms**: Only `RegistrationFormType` exists for student registration
- **Templates**: List pages use a consistent design language (dark blue gradient headers, white cards, Bootstrap 5.3, custom `.table-modern` styling)
- **Database**: Migration `Version20261029194016.php` exists but hasn't been run; `.env` points to PostgreSQL which may not be available — XAMPP suggests MySQL/MariaDB

### Key Decisions
- **Database**: Switch `DATABASE_URL` to MySQL (XAMPP environment) so migrations can run
- **Form pattern**: Use Symfony Form types with `EntityType` for relationships (e.g., Track selection in Student form, Company selection in CompanySupervisor form)
- **CRUD pattern**: Follow the existing `AdminUserController::toggle()` pattern — controller actions with `EntityManagerInterface`, CSRF tokens for mutations, flash messages, and redirect-after-post
- **Template pattern**: Reuse the existing design language (page-header gradient, data-card, table-modern classes) for consistency
- **Order of implementation**: Track → Company → AcademicSupervisor → CompanySupervisor → Student (dependencies first — Student depends on Track, CompanySupervisor depends on Company)
- **Password handling**: For user subclasses (Student, AcademicSupervisor, CompanySupervisor), include a `plainPassword` field in admin forms and hash it with `UserPasswordHasherInterface`

### Proposed Changes

#### 1. Database Setup
- Update `.env` DATABASE_URL to use MySQL (matching XAMPP)
- Run `php bin/console doctrine:migrations:migrate --no-interaction`
- Run `php bin/console doctrine:fixtures:load --no-interaction`

#### 2. Missing Repositories
Create 5 repository classes extending `ServiceEntityRepository`:
- `StudentRepository`, `AcademicSupervisorRepository`, `CompanyRepository`, `CompanySupervisorRepository`, `TrackRepository`
- Update entity annotations with `repositoryClass` where needed

#### 3. Form Types (5 new files)
- `TrackType`: name, code
- `CompanyType`: name, sector, city, isVerified (checkbox)
- `AcademicSupervisorType`: firstName, lastName, email, department, specialties, maxStudents, plainPassword
- `CompanySupervisorType`: firstName, lastName, email, company (EntityType), jobTitle, plainPassword
- `StudentType`: firstName, lastName, email, studentNumber, track (EntityType), level, bio, plainPassword

#### 4. Controller Changes (modify 5 existing controllers)
Each controller gets:
- `new()` — render form
- `create()` — handle POST, validate, persist, flash, redirect to index
- `edit({id})` — render pre-filled form
- `update({id})` — handle POST, validate, flush, flash, redirect to show
- `delete({id})` — handle POST with CSRF, remove, flush, flash, redirect to index

#### 5. Templates (15 new files: form + delete confirm for each entity)
- `track/_form.html.twig`, `track/new.html.twig`, `track/edit.html.twig`, `track/delete.html.twig`
- `company/_form.html.twig`, `company/new.html.twig`, `company/edit.html.twig`, `company/delete.html.twig`
- `academic_supervisor/_form.html.twig`, `academic_supervisor/new.html.twig`, `academic_supervisor/edit.html.twig`, `academic_supervisor/delete.html.twig`
- `company_supervisor/_form.html.twig`, `company_supervisor/new.html.twig`, `company_supervisor/edit.html.twig`, `company_supervisor/delete.html.twig`
- `student/_form.html.twig`, `student/new.html.twig`, `student/edit.html.twig`, `student/delete.html.twig`

#### 6. Update List Pages (5 existing templates)
Add action buttons to each list page:
- "Ajouter" button in page header (link to `new` route)
- "Modifier" and "Supprimer" buttons in each table row

### Architecture Diagram

```mermaid
graph LR
  A[List page] -->|Ajouter| B[new action]
  B --> C[Form template]
  C -->|POST| D[create action]
  D -->|valid| E[Entity persist]
  E -->|redirect| A
  A -->|Modifier| F[edit action]
  F --> C
  C -->|POST| G[update action]
  G -->|valid| H[Entity flush]
  H -->|redirect| I[show page]
  A -->|Supprimer| J[delete action]
  J -->|POST+CSRF| K[Entity remove]
  K -->|redirect| A
```

### Risks
- **Database connection**: `.env` points to PostgreSQL; XAMPP uses MySQL. Need to update `DATABASE_URL` before running migrations.
- **Delete cascades**: Deleting a Track with students, or a Company with supervisors, will fail. Add checks or cascade rules in delete actions.
- **Password in admin forms**: Admin-created users need passwords; include `plainPassword` in forms for user subclasses.

# Delivery Steps

### ✓ Step 1: Set up database and create missing repositories
Make the app runnable by configuring the database and creating the missing repository classes.
- Update `.env` DATABASE_URL to use MySQL/MariaDB (XAMPP default)
- Run `php bin/console doctrine:migrations:migrate --no-interaction` to create tables
- Run `php bin/console doctrine:fixtures:load --no-interaction` to seed sample data
- Create `StudentRepository.php`, `AcademicSupervisorRepository.php`, `CompanyRepository.php`, `CompanySupervisorRepository.php`, `TrackRepository.php` extending `ServiceEntityRepository`
- Add `repositoryClass` annotations to `Company` and `Track` entities

### ✓ Step 2: CRUD for Track (create, edit, delete)
Add full CRUD operations for the Track entity — no dependencies, simplest entity.
- Create `TrackType` form (name, code fields with NotBlank constraints)
- Add `new()`, `create()`, `edit()`, `update()`, `delete()` actions to `TrackController`
- Create templates: `track/_form.html.twig`, `track/new.html.twig`, `track/edit.html.twig`, `track/show.html.twig`
- Update `track/index.html.twig` with "Ajouter" button and "Modifier" / "Supprimer" action buttons per row

### ✓ Step 3: CRUD for Company (create, edit, delete)
Add full CRUD operations for the Company entity.
- Create `CompanyType` form (name, sector, city, isVerified checkbox)
- Add `new()`, `create()`, `edit()`, `update()`, `delete()` actions to `CompanyController`
- Create templates: `company/_form.html.twig`, `company/new.html.twig`, `company/edit.html.twig`
- Update `company/index.html.twig` with "Ajouter" button and "Modifier" / "Supprimer" action buttons per row

### ✓ Step 4: CRUD for AcademicSupervisor (create, edit, delete)
Add full CRUD for AcademicSupervisor — a User subclass, so include password handling.
- Create `AcademicSupervisorType` form (firstName, lastName, email, department, specialties, maxStudents, plainPassword with RepeatedType)
- Add `new()`, `create()`, `edit()`, `update()`, `delete()` actions to `AcademicSupervisorController`; hash password with `UserPasswordHasherInterface`
- Create templates: `academic_supervisor/_form.html.twig`, `academic_supervisor/new.html.twig`, `academic_supervisor/edit.html.twig`
- Update `academic_supervisor/index.html.twig` with "Ajouter" button and "Modifier" / "Supprimer" action buttons per row

### ✓ Step 5: CRUD for CompanySupervisor (create, edit, delete)
Add full CRUD for CompanySupervisor — a User subclass with a Company relationship.
- Create `CompanySupervisorType` form (firstName, lastName, email, company as EntityType dropdown, jobTitle, plainPassword)
- Add `new()`, `create()`, `edit()`, `update()`, `delete()` actions to `CompanySupervisorController`; hash password
- Create templates: `company_supervisor/_form.html.twig`, `company_supervisor/new.html.twig`, `company_supervisor/edit.html.twig`
- Update `company_supervisor/index.html.twig` with "Ajouter" button and "Modifier" / "Supprimer" action buttons per row

### ✓ Step 6: CRUD for Student (create, edit, delete)
Add full CRUD for Student — a User subclass with a Track relationship, most fields.
- Create `StudentType` form (firstName, lastName, email, studentNumber, track as EntityType dropdown, level, bio, plainPassword)
- Add `new()`, `create()`, `edit()`, `update()`, `delete()` actions to `StudentController`; hash password
- Create templates: `student/_form.html.twig`, `student/new.html.twig`, `student/edit.html.twig`
- Update `student/index.html.twig` with "Ajouter" button and "Modifier" / "Supprimer" action buttons per row
- Verify all routes with `php bin/console debug:router` and test the app

---

### ✓ Step 7: Design upgrade — global stylesheet, base template, dashboard, login
Upgrade the entire application design to match the landing page's modern, clean aesthetic.
- Create global design system in `assets/styles/app.css` with CSS variables, components
- Redesign `base.html.twig` — modern navbar, organized admin dropdown, flash messages, footer
- Redesign `home/index.html.twig` — stat cards, data cards, info cards, empty states
- Redesign `security/login.html.twig` — match landing page style
- Update all list pages with modern card-based layout
- Update all form pages with clean input styling
- Update all detail/show pages with info cards

---

# Additional Phases (beyond original plan)

### ✓ Step 27: Landing page & route restructure
- Create public landing page at `/` describing PFE Compass roles and features
- Move dashboard from `/` to `/home` with ROLE_USER access control
- Add hero section, role cards, feature highlights, and call-to-action

### ✓ Step 28: Badge color fix & PFE subject index design
- Fix white/blank badge colors across all templates with vibrant solid colors
- Rewrite `pfe_subject/index.html.twig` to use global design system

### ✓ Step 29: Bug fixes — Access Denied, form variables, CSRF tokens
- Fix Access Denied on dashboard PFE detail links for non-admin users
- Fix "Variable 'form' does not exist" on all edit/new form pages
- Fix CSRF token error on `/applications` page
- Company Supervisor can now accept/reject applications

---

### ✓ Step 30: Design upgrade — remaining list pages
Convert all remaining list pages to use the global design system (remove inline styles, use global CSS classes).
- `academic_supervisor/index.html.twig`
- `company_supervisor/index.html.twig`
- `offer/index.html.twig` (admin list)
- `convention/index.html.twig` (admin list)
- `milestone/index.html.twig` (admin list)
- `application/index.html.twig`
- `risk_score/index.html.twig`
- `defense/` templates (rooms, availabilities, list)
- `notification/index.html.twig`
- `admin/user/index.html.twig`

### * Step 31: Design upgrade — remaining form/show pages
Convert all remaining form and show pages to use the global design system.
- `academic_supervisor/_form.html.twig`, `new.html.twig`, `edit.html.twig`
- `company_supervisor/_form.html.twig`, `new.html.twig`, `edit.html.twig`
- `offer/_form.html.twig`, `new.html.twig`, `edit.html.twig`
- `convention/_form.html.twig`, `new.html.twig`, `edit.html.twig`
- `milestone/_form.html.twig`, `new.html.twig`, `edit.html.twig`
- `deliverable/_form.html.twig`, `new.html.twig`, `edit.html.twig`
- `pfe_subject/show.html.twig`
- `company/show.html.twig`
- `track/show.html.twig`
- `academic_supervisor/show.html.twig`
- `company_supervisor/show.html.twig`
- `risk_score/show.html.twig`
- `defense/` templates

### Step 32: Polish & final cleanup
Final polish of the application:
- Ensure all pages use consistent design language
- Fix any remaining inline styles
- Add proper empty states for all list pages
- Ensure all flash messages use consistent styling
- Verify all navigation links work for all roles
- Test the full PFE lifecycle end-to-end
- Commit and push final changes

---

# Phase 1: Offers & Applications (from Cahier des Charges)

### Overview
Build the "Offers & Matching" module (Module B from the spec): companies publish PFE offers, students browse and apply, company supervisors manage applications, and admins have full oversight.

### ✓ Step 7: Offer entity, repository, and migration
Create the Offer entity with fields from the spec (BF-06): title, description, required skills, duration, company (ManyToOne), status (Open/Closed/Filled), and timestamps. Create OfferRepository with helper methods. Run migration.

### ✓ Step 8: Application entity, repository, and migration
Create the Application entity (BF-08): student (ManyToOne), offer (ManyToOne), motivation text, status (Pending/Accepted/Rejected), and createdAt. Add OneToMany `applications` to Offer entity. Run migration.

### ✓ Step 9: Offer CRUD for Admin & CompanySupervisor
Create OfferType form, OfferController with full CRUD. Admin can manage all offers; CompanySupervisor can manage offers from their company. Create templates and update navigation.

### ✓ Step 10: Student browse & apply to offers
Add a public-facing offers browse page for students with filtering by company/sector/status. Student can view offer details and submit an application with motivation. Create ApplicationType form and application submission flow.

### ✓ Step 11: Application management for supervisors & admin
CompanySupervisor can view applications for their company's offers and accept/reject. Admin can view all applications. Update ApplicationController with accept/reject actions. Add dashboard stats and navigation links.

---
# Phase 2: Convention Workflow (from Cahier des Charges)

### Overview
Build the "Convention Workflow" module (Module C from the spec, BF-11 through BF-13): conventions with 3-level validation workflow (company → academic → admin), PDF-ready content, and role-based validation actions.

### ✓ Step 12: Convention entity, repository, and workflow configuration
Create the Convention entity with fields: title, content, workflowPlace (draft/company_validated/academic_validated/admin_validated/signed/rejected), comments per validator, validation timestamps, student, company, academicSupervisor, companySupervisor, start/end dates. Configure Symfony Workflow component with places and transitions. Create ConventionRepository. Run migration.

### ✓ Step 13: Convention CRUD for Admin
Create ConventionType form, ConventionController with full admin CRUD (index, show, new, create, edit, update, delete). Admin can manage all conventions and perform final validation/signing.

### ✓ Step 14: Role-based validation views
Create views for Company Supervisor (validate/reject draft conventions), Academic Supervisor (validate/reject company-validated conventions), and Student (view their own conventions). Add workflow timeline visualization on show page.

### ✓ Step 15: Navigation and dashboard updates
Add convention links to navigation for all roles. Add convention stats to dashboard (total, signed, pending).

---
# Phase 4: Risk Scoring Engine (from Cahier des Charges)

### Overview
Build the "Risk Scoring Engine" module (Module E from the spec, BF-20 through BF-22): automated risk scoring (0-100) based on weighted rules, risk factor display, and alert system for at-risk students.

### ✓ Step 16: RiskScore entity, repository, and migration
Create the RiskScore entity with fields: student (ManyToOne), pfeSubject (ManyToOne), score (0-100), riskLevel (Low/Medium/High/Critical), riskFactors (JSON array of factor names), lastCalculatedAt, createdAt, updatedAt. Create RiskScoreRepository with findAtRisk, findByRiskLevel, getAverageScore methods. Run migration.

### ✓ Step 17: RiskCalculator service
Create RiskCalculator service with weighted rules: milestone delays (30%), inactivity periods (25%), rejected milestones (20%), deliverable gaps (15%), unanswered comments (10%). Each factor produces a sub-score and description. The service calculates the total risk score and determines risk level.

### ✓ Step 18: RiskScore CRUD for Admin
Create RiskScoreController with admin actions: index (list all risk scores sorted by score desc), show (detail view with factor breakdown), recalculate (trigger recalculation for all students), and export (CSV export of risk data). Create styled templates matching the design language.

### ✓ Step 19: Dashboard integration & navigation
Add risk score stats to admin dashboard (at-risk count, average score). Add "Score de risque" link to admin dropdown. Show risk score badge on student list page. Add risk visualization (gauge/bar) on student detail view.

---
# Phase 5: Defense Scheduling (from Cahier des Charges)

### Overview
Build the "Defense Scheduling" module (Module F from the spec, BF-24 through BF-29): constraint-based defense planning with juries, rooms, availabilities, and a greedy heuristic algorithm for conflict-free scheduling.

### ✓ Step 20: Defense entities, repositories, and migration
Create DefenseRoom entity (name, capacity, building), DefenseAvailability entity (user, date, startTime, endTime), and Jury entity (pfeSubject, defenseDate, defenseRoom, juryMembers collection). Create repositories. Run migration.

### ✓ Step 21: Defense scheduling algorithm & service
Create DefenseScheduler service with greedy heuristic: sort defenses by fewest common availability slots first, then assign room + time slot avoiding conflicts on juries and rooms.

### ✓ Step 22: Defense CRUD for Admin
Create DefenseRoomType, DefenseAvailabilityType forms. DefenseController with full CRUD for rooms, availability management, and scheduling trigger. Create styled templates.

### ✓ Step 23: Dashboard integration & navigation
Add defense links to admin nav. Add defense stats to dashboard. Show scheduled defenses on admin panel with conflict detection.

---
# Phase 6: Notifications (from Cahier des Charges)

### Overview
Build the "Notifications" module (BF-33 from the spec): in-app notification system for status changes, new assignments, and upcoming deadlines across all modules.

### ✓ Step 24: Notification entity, repository, and migration
Create Notification entity (user, type, title, message, isRead, relatedEntity, relatedId, createdAt). Create NotificationRepository. Run migration.

### ✓ Step 25: Notification service
Create NotificationService for sending notifications on key events: PFE status change, new assignment, milestone due, defense scheduled, application accepted/rejected.

### ✓ Step 26: Notification UI & integration
Add notification bell icon in navbar with unread count badge. Create notification dropdown/list page. Add mark as read / mark all as read actions. Integrate notifications into existing controllers.
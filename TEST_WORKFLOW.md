# PFE Compass — Complete Test Workflow

## 📋 Overview

This document provides a step-by-step checklist to test every feature of the PFE Compass application across all user roles.

---

## 🔐 Test Accounts

All accounts use the password: **`Password123!`**

| Role | Email | Assigned Roles |
|------|-------|---------------|
| **Admin** | `admin@pfe.test` | `ROLE_ADMIN` |
| **Responsable** | `responsable@pfe.test` | `ROLE_ADMINISTRATION` |
| **Academic Supervisor** | `karim@pfe.test` | `ROLE_ACADEMIC_SUPERVISOR` |
| **Student** | `yasmine@pfe.test` | `ROLE_STUDENT` |
| **Company Supervisor** | `supervisor@orange.ma` | `ROLE_COMPANY_SUPERVISOR` |

**App URL:** http://127.0.0.1:8000

---

## 🔧 Pre-requisites

- [ ] XAMPP MySQL is running
- [ ] Symfony development server is running (`php -S 127.0.0.1:8000 -t public`)
- [ ] Database has fixtures loaded (`php bin/console doctrine:fixtures:load --no-interaction`)
- [ ] Browser cookies cleared for `127.0.0.1:8000` (or use incognito mode)

---

# PART 1: PUBLIC ROUTES (No Login)

## 1.1 Login Page

- [ ] **Navigate to** `/login`
- [ ] **Expected**: Login form with email/password fields, "Se connecter" button
- [ ] **Expected**: Link to student registration page
- [ ] **Test**: Try logging in with wrong credentials → Error message appears
- [ ] **Test**: Log in with `admin@pfe.test` / `Password123!` → Redirects to dashboard

## 1.2 Student Registration

- [ ] **Navigate to** `/register` (while logged out)
- [ ] **Expected**: Registration form with fields: firstName, lastName, email, studentNumber, password (confirmed)
- [ ] **Test**: Submit with valid data → Success message, email verification notice
- [ ] **Test**: Submit with duplicate email → Validation error
- [ ] **Test**: Submit with mismatched passwords → Validation error

---

# PART 2: ADMIN ROLE (`admin@pfe.test`)

## 2.1 Dashboard

- [ ] **Navigate to** `/` (logged in as admin)
- [ ] **Expected**: Stat cards showing counts for:
  - Étudiants (Students)
  - Entreprises (Companies)
  - Encadrants (Supervisors)
  - Filières (Tracks)
  - Sujets PFE (PFE Subjects)
  - Offres (Offers)
  - Conventions
  - Jalons (Milestones)
  - Scores de risque (Risk Scores)
  - Soutenances (Defenses)
- [ ] **Expected**: Quick action buttons for common tasks
- [ ] **Expected**: Admin dropdown in navigation with all management links

## 2.2 Filières (Tracks) CRUD

### List
- [ ] **Navigate to** `/admin/tracks`
- [ ] **Expected**: Table with all tracks (name, code)
- [ ] **Expected**: "Ajouter une filière" button in header
- [ ] **Expected**: "Modifier" (pencil) and "Supprimer" (trash) buttons per row

### Create
- [ ] **Click** "Ajouter une filière"
- [ ] **Navigate to** `/admin/tracks/new`
- [ ] **Expected**: Form with fields: Nom (name), Code
- [ ] **Test**: Submit with valid data → Flash message "Filière créée avec succès", redirect to list
- [ ] **Test**: Submit empty → Validation errors

### Edit
- [ ] **Click** "Modifier" on a track row
- [ ] **Navigate to** `/admin/tracks/{id}/edit`
- [ ] **Expected**: Pre-filled form with existing data
- [ ] **Test**: Change name, click "Enregistrer" → Flash message "Filière mise à jour", redirect to show page

### Delete
- [ ] **Click** "Supprimer" on a track row
- [ ] **Expected**: JavaScript confirmation dialog
- [ ] **Test**: Confirm → Track deleted, flash message, redirect to list
- [ ] **Test**: Cancel → Stay on list page

## 2.3 Entreprises (Companies) CRUD

### List
- [ ] **Navigate to** `/admin/companies`
- [ ] **Expected**: Table with companies (name, sector, city, verification status)
- [ ] **Expected**: "Ajouter une entreprise" button

### Create
- [ ] **Navigate to** `/admin/companies/new`
- [ ] **Expected**: Form with fields: Nom, Secteur, Ville, Vérifiée (checkbox)
- [ ] **Test**: Create company → Success, appears in list

### Edit & Delete
- [ ] **Test**: Edit a company → Changes saved
- [ ] **Test**: Delete a company → Removed from list

## 2.4 Encadrants Universitaires (Academic Supervisors) CRUD

### List
- [ ] **Navigate to** `/admin/academics`
- [ ] **Expected**: Table with academic supervisors (name, email, department, specialties)

### Create
- [ ] **Navigate to** `/admin/academics/new`
- [ ] **Expected**: Form with fields: firstName, lastName, email, department, specialties, maxStudents, password (confirmed)
- [ ] **Test**: Create with valid data → Success, user gets `ROLE_ACADEMIC_SUPERVISOR`

### Edit
- [ ] **Navigate to** `/admin/academics/{id}/edit`
- [ ] **Expected**: Pre-filled form, password fields optional (leave blank to keep existing)
- [ ] **Test**: Update department → Saved

### Delete
- [ ] **Test**: Delete an academic supervisor → Removed

## 2.5 Encadrants Entreprise (Company Supervisors) CRUD

### List
- [ ] **Navigate to** `/admin/company-supervisors`
- [ ] **Expected**: Table with company supervisors (name, email, company, job title)

### Create
- [ ] **Navigate to** `/admin/company-supervisors/new`
- [ ] **Expected**: Form with fields: firstName, lastName, email, company (dropdown), jobTitle, password (confirmed)
- [ ] **Test**: Create → Success, linked to selected company

### Edit & Delete
- [ ] **Test**: Edit → Changes saved
- [ ] **Test**: Delete → Removed

## 2.6 Étudiants (Students) CRUD

### List
- [ ] **Navigate to** `/admin/students`
- [ ] **Expected**: Table with students (name, email, student number, track, level)
- [ ] **Expected**: Risk score badge per student (if calculated)

### Create
- [ ] **Navigate to** `/admin/students/new`
- [ ] **Expected**: Form with fields: firstName, lastName, email, studentNumber, track (dropdown), level, bio, password (confirmed)
- [ ] **Test**: Create student → Success, gets `ROLE_STUDENT` and `isVerified=true`

### Edit
- [ ] **Navigate to** `/admin/students/{id}/edit`
- [ ] **Expected**: Pre-filled form with all fields
- [ ] **Test**: Update level → Saved

### Delete
- [ ] **Test**: Delete a student → Removed

## 2.7 Sujets PFE (PFE Subjects) CRUD

### List
- [ ] **Navigate to** `/admin/pfe`
- [ ] **Expected**: Table with PFE subjects (title, code, status badge, student, supervisors, company)

### Create
- [ ] **Navigate to** `/admin/pfe/new`
- [ ] **Expected**: Form with sections:
  - **General**: Title, code, status (dropdown), description
  - **Assignments**: Student (required dropdown), academic supervisor, company supervisor, company
  - **Dates**: Start date, end date, defense date
  - **Evaluation**: Grade, comments
- [ ] **Test**: Create PFE subject → Success

### Show
- [ ] **Navigate to** `/admin/pfe/{id}`
- [ ] **Expected**: Detail page with info cards for all sections
- [ ] **Expected**: Status badge, action buttons (Edit, Delete)
- [ ] **Expected**: Danger zone for deletion

### Edit & Delete
- [ ] **Test**: Edit PFE subject → Changes saved
- [ ] **Test**: Delete PFE subject → Removed

## 2.8 Offres PFE (PFE Offers) CRUD

### List
- [ ] **Navigate to** `/offers/admin`
- [ ] **Expected**: Table with offers (title, company, status, application count)

### Create
- [ ] **Navigate to** `/offers/admin/new`
- [ ] **Expected**: Form with fields: Title, description, required skills, duration, location, status, company (dropdown)
- [ ] **Test**: Create offer → Success, status "Open"

### Edit & Delete
- [ ] **Test**: Edit offer → Changes saved
- [ ] **Test**: Delete offer → Removed

## 2.9 Candidatures (Applications)

### List
- [ ] **Navigate to** `/applications`
- [ ] **Expected**: Table with all applications (student, offer, motivation, status, date)
- [ ] **Expected**: "Accepter" and "Rejeter" buttons per application

### Accept/Reject
- [ ] **Test**: Click "Accepter" on a pending application → Status changes to "Accepted"
- [ ] **Test**: Click "Rejeter" on a pending application → Status changes to "Rejected"

## 2.10 Conventions CRUD

### List
- [ ] **Navigate to** `/conventions/admin`
- [ ] **Expected**: Table with conventions (title, student, company, workflow status badge)

### Create
- [ ] **Navigate to** `/conventions/admin/new`
- [ ] **Expected**: Form with fields: Title, content, student, company, academic supervisor, company supervisor, start/end dates
- [ ] **Test**: Create convention → Status "draft"

### Show
- [ ] **Navigate to** `/conventions/admin/{id}`
- [ ] **Expected**: Detail page with:
  - Workflow timeline visualization (current step highlighted)
  - Comments section per validator
  - Content preview
  - Action buttons based on current workflow state

### Workflow Validation
- [ ] **Test**: Admin validates a convention → `/conventions/{id}/admin-validate` (POST)
- [ ] **Test**: Admin signs a convention → `/conventions/{id}/sign` (POST)
- [ ] **Expected**: Signed conventions cannot be edited

### Edit & Delete
- [ ] **Test**: Edit draft convention → Changes saved
- [ ] **Test**: Delete convention → Removed

## 2.11 Jalons (Milestones) CRUD

### List
- [ ] **Navigate to** `/milestones/admin`
- [ ] **Expected**: Table with milestones (type, title, PFE subject, status, due date, weight)

### Create
- [ ] **Navigate to** `/milestones/admin/new`
- [ ] **Expected**: Form with fields: Type (dropdown), title, description, status, due date, weight, PFE subject (dropdown)
- [ ] **Test**: Create milestone → Success

### Show
- [ ] **Navigate to** `/milestones/admin/{id}`
- [ ] **Expected**: Detail page with milestone info and deliverables list

### Deliverables
- [ ] **Navigate to** `/milestones/admin/{milestoneId}/deliverable/new`
- [ ] **Expected**: Form with fields: Title, description, file upload (PDF/DOC/ZIP/TXT, max 10MB), version, status, evaluator comments, score
- [ ] **Test**: Upload a file → File saved to `public/uploads/deliverables/`
- [ ] **Test**: Edit deliverable → Changes saved
- [ ] **Test**: Delete deliverable → File removed from disk

### Edit & Delete
- [ ] **Test**: Edit milestone → Changes saved
- [ ] **Test**: Delete milestone → Removed

## 2.12 Score de Risque (Risk Scoring)

### List
- [ ] **Navigate to** `/admin/risk`
- [ ] **Expected**: Table with risk scores sorted by score (descending)
- [ ] **Expected**: Risk level badges (Low, Medium, High, Critical)
- [ ] **Expected**: Filter by risk level

### Recalculate
- [ ] **Click** "Recalculer tous les scores"
- [ ] **Navigate to** `/admin/risk/recalculate` (POST)
- [ ] **Expected**: Risk scores recalculated for all students based on 5 weighted factors:
  - Milestone delays (30%)
  - Inactivity periods (25%)
  - Rejected milestones (20%)
  - Deliverable gaps (15%)
  - Unanswered comments (10%)

### Detail
- [ ] **Navigate to** `/admin/risk/{id}`
- [ ] **Expected**: Detail view with:
  - Student info
  - Total risk score (0-100) with gauge visualization
  - Factor breakdown with sub-scores and descriptions
  - Risk level determination

## 2.13 Soutenances (Defense Scheduling)

### Defense Rooms
- [ ] **Navigate to** `/admin/defense/rooms`
- [ ] **Expected**: List of defense rooms (name, capacity, building)
- [ ] **Test**: Create room → Success
- [ ] **Test**: Edit room → Changes saved
- [ ] **Test**: Delete room → Removed

### Availabilities
- [ ] **Navigate to** `/admin/defense/availabilities`
- [ ] **Expected**: List of jury member availabilities (user, date, time slots)
- [ ] **Test**: Create availability → Success
- [ ] **Test**: Delete availability → Removed

### Scheduling
- [ ] **Click** "Planifier les soutenances"
- [ ] **Navigate to** `/admin/defense/schedule` (POST)
- [ ] **Expected**: Greedy heuristic algorithm runs:
  1. Finds PFEs needing scheduling (Completed/Under Review status)
  2. Collects jury members (student + supervisors)
  3. Finds common availability slots
  4. Sorts by most constrained first
  5. Assigns room + time avoiding conflicts

### Defense List
- [ ] **Navigate to** `/admin/defense/list`
- [ ] **Expected**: Table with scheduled defenses (PFE, date, room, jury members, status)
- [ ] **Test**: View defense detail → Jury info, room, timeline
- [ ] **Test**: Delete defense → Removed

## 2.14 Notifications

### Bell Icon
- [ ] **Expected**: Bell icon in navbar with unread count badge
- [ ] **Expected**: Badge updates via AJAX on page load

### Notification List
- [ ] **Navigate to** `/notifications`
- [ ] **Expected**: List of notifications (type icon, title, message, timestamp, read/unread)
- [ ] **Test**: Click "Marquer comme lu" → Notification marked read
- [ ] **Test**: Click "Tout marquer comme lu" → All notifications marked read

---

# PART 3: STUDENT ROLE (`yasmine@pfe.test`)

## 3.1 Dashboard

- [ ] **Log in as** `yasmine@pfe.test` / `Password123!`
- [ ] **Navigate to** `/`
- [ ] **Expected**: Student-specific dashboard with:
  - "Mes sujets PFE" cards (title, status, supervisors, company, dates, grade)
  - "Mes informations" sidebar (student number, track, level)
  - Link to full profile page

## 3.2 Student Profile

- [ ] **Navigate to** `/mon-profil`
- [ ] **Expected**: Profile page with student info (name, email, student number, track, level, bio)

## 3.3 Browse PFE Offers

- [ ] **Navigate to** `/offers/browse`
- [ ] **Expected**: Card-based layout showing open offers
- [ ] **Expected**: Search bar and status filter
- [ ] **Expected**: Each card shows: title, company, location, duration, skills

## 3.4 Apply to Offer

- [ ] **Click** on an offer card
- [ ] **Navigate to** `/offers/{id}`
- [ ] **Expected**: Offer detail page with full description and apply form
- [ ] **Test**: Submit application with motivation → Success, redirect to applications list
- [ ] **Test**: Try to apply again → "Already applied" message

## 3.5 My Applications

- [ ] **Navigate to** `/applications/my-applications`
- [ ] **Expected**: List of student's applications with status badges (Pending/Accepted/Rejected)
- [ ] **Expected**: Shows offer title, company, motivation, submission date

## 3.6 My Conventions

- [ ] **Navigate to** `/conventions/my-conventions`
- [ ] **Expected**: Read-only view of student's conventions
- [ ] **Expected**: Workflow timeline showing current status

## 3.7 My Milestones

- [ ] **Navigate to** `/milestones/my-milestones`
- [ ] **Expected**: List of milestones for student's PFE subjects
- [ ] **Expected**: Status badges, due dates, progress indicators

## 3.8 My PFE Subjects

- [ ] **Navigate to** `/admin/pfe/my-pfes`
- [ ] **Expected**: List of PFE subjects assigned to the student
- [ ] **Expected**: Can view detail at `/admin/pfe/my-pfe/{id}` (read-only)

## 3.9 Notifications

- [ ] **Navigate to** `/notifications`
- [ ] **Expected**: Student-specific notifications
- [ ] **Test**: Mark as read → Badge count decreases

---

# PART 4: ACADEMIC SUPERVISOR ROLE (`karim@pfe.test`)

## 4.1 Dashboard

- [ ] **Log in as** `karim@pfe.test` / `Password123!`
- [ ] **Navigate to** `/`
- [ ] **Expected**: Academic-specific dashboard with:
  - "Mes sujets encadrés" cards (title, status, student, company, dates)
  - "Mes étudiants" sidebar with avatar cards and counts

## 4.2 My Conventions

- [ ] **Navigate to** `/conventions/my-academic`
- [ ] **Expected**: List of conventions awaiting academic validation
- [ ] **Expected**: "Valider" and "Rejeter" buttons per convention

### Validate
- [ ] **Test**: Click "Valider" on a convention → `/conventions/{id}/academic-validate` (POST)
- [ ] **Expected**: Convention moves to next workflow step

### Reject
- [ ] **Test**: Click "Rejeter" with comment → `/conventions/{id}/academic-reject` (POST)
- [ ] **Expected**: Convention sent back to previous step with comment

## 4.3 Supervised Milestones

- [ ] **Navigate to** `/milestones/supervisor/milestones`
- [ ] **Expected**: List of milestones for supervised PFE subjects
- [ ] **Expected**: Can view deliverables and evaluation status

## 4.4 My PFE Subjects

- [ ] **Navigate to** `/admin/pfe/my-pfes`
- [ ] **Expected**: List of PFE subjects where academic is assigned as supervisor
- [ ] **Expected**: Can view detail at `/admin/pfe/my-pfe/{id}` (read-only)

## 4.5 Notifications

- [ ] **Navigate to** `/notifications`
- [ ] **Expected**: Academic-specific notifications

---

# PART 5: COMPANY SUPERVISOR ROLE (`supervisor@orange.ma`)

## 5.1 Dashboard

- [ ] **Log in as** `supervisor@orange.ma` / `Password123!`
- [ ] **Navigate to** `/`
- [ ] **Expected**: Company-specific dashboard with:
  - "Projets de mon entreprise" cards (title, status, student, academic supervisor, dates)
  - "Mon entreprise" sidebar (company name, sector, city, job title)

## 5.2 Company Applications

- [ ] **Navigate to** `/applications/my-company`
- [ ] **Expected**: List of applications for company's offers
- [ ] **Expected**: "Accepter" and "Rejeter" buttons

### Accept/Reject
- [ ] **Test**: Accept application → Status changes to "Accepted"
- [ ] **Test**: Reject application → Status changes to "Rejected"

## 5.3 Company Conventions

- [ ] **Navigate to** `/conventions/my-company`
- [ ] **Expected**: List of company's conventions awaiting validation
- [ ] **Expected**: "Valider" and "Rejeter" buttons

### Validate
- [ ] **Test**: Validate convention → `/conventions/{id}/company-validate` (POST)
- [ ] **Expected**: Convention moves to academic validation step

### Reject
- [ ] **Test**: Reject convention with comment → `/conventions/{id}/company-reject` (POST)
- [ ] **Expected**: Convention sent back to draft with comment

## 5.4 My PFE Subjects

- [ ] **Navigate to** `/admin/pfe/my-pfes`
- [ ] **Expected**: List of PFE subjects where company supervisor is assigned
- [ ] **Expected**: Can view detail at `/admin/pfe/my-pfe/{id}` (read-only)

## 5.5 Notifications

- [ ] **Navigate to** `/notifications`
- [ ] **Expected**: Company supervisor-specific notifications

---

# PART 6: END-TO-END SCENARIOS

## Scenario A: Full PFE Lifecycle

1. [ ] **Admin** creates a Track (Filière)
2. [ ] **Admin** creates a Company
3. [ ] **Admin** creates a Student with the Track
4. [ ] **Admin** creates an Academic Supervisor
5. [ ] **Admin** creates a Company Supervisor linked to the Company
6. [ ] **Admin** creates a PFE Offer from the Company
7. [ ] **Student** browses offers and applies with motivation
8. [ ] **Company Supervisor** accepts the application
9. [ ] **Admin** creates a PFE Subject linking student, supervisors, and company
10. [ ] **Admin** creates a Convention
11. [ ] **Company Supervisor** validates the convention
12. [ ] **Academic Supervisor** validates the convention
13. [ ] **Admin** validates and signs the convention
14. [ ] **Admin** creates Milestones for the PFE
15. [ ] **Admin** recalculates risk scores
16. [ ] **Admin** sets up defense rooms and availabilities
17. [ ] **Admin** runs the defense scheduling algorithm

## Scenario B: Risk Score Calculation

1. [ ] **Admin** creates a PFE with milestones
2. [ ] **Admin** marks some milestones as overdue/rejected
3. [ ] **Admin** recalculates risk scores
4. [ ] **Verify**: Risk score reflects the weighted factors correctly
5. [ ] **Verify**: Student list shows risk badge

## Scenario C: Convention Workflow

1. [ ] **Admin** creates a convention (status: draft)
2. [ ] **Company Supervisor** validates → status: company_validated
3. [ ] **Academic Supervisor** validates → status: academic_validated
4. [ ] **Admin** validates → status: admin_validated
5. [ ] **Admin** signs → status: signed
6. [ ] **Verify**: Signed convention cannot be edited
7. [ ] **Test rejection**: Create new convention, reject at company step → status: rejected

---

# PART 7: ERROR HANDLING

## 7.1 Access Control

- [ ] **Student** tries `/admin/students` → Access Denied (403)
- [ ] **Student** tries `/admin/tracks` → Access Denied (403)
- [ ] **Academic Supervisor** tries `/admin/companies` → Access Denied (403)
- [ ] **Company Supervisor** tries `/admin/academics` → Access Denied (403)
- [ ] **Non-admin** tries `/admin/pfe/9` → Access Denied (403)
- [ ] **Non-admin** uses `/admin/pfe/my-pfes` → Success (own PFEs only)

## 7.2 Form Validation

- [ ] **Test**: Submit empty required fields → Validation errors displayed
- [ ] **Test**: Submit invalid email → Validation error
- [ ] **Test**: Submit duplicate student number → Validation error
- [ ] **Test**: Submit file > 10MB → Validation error

## 7.3 CSRF Protection

- [ ] **Test**: Delete via direct URL (GET instead of POST) → CSRF error
- [ ] **Test**: Submit form without CSRF token → Validation error

---

# PART 8: DATABASE VERIFICATION

Run these commands to verify data integrity:

```bash
# Check all tables exist
php bin/console doctrine:schema:validate

# Check student count
php bin/console doctrine:query:sql "SELECT COUNT(*) FROM student"

# Check user roles
php bin/console doctrine:query:sql "SELECT id, email, roles FROM user"

# Check PFE subjects
php bin/console doctrine:query:sql "SELECT id, title, status FROM pfe_subject"

# Check offers
php bin/console doctrine:query:sql "SELECT id, title, status FROM offer"

# Check conventions
php bin/console doctrine:query:sql "SELECT id, title, workflow_place FROM convention"

# Check milestones
php bin/console doctrine:query:sql "SELECT id, title, status, due_date FROM milestone"

# Check risk scores
php bin/console doctrine:query:sql "SELECT id, student_id, score, risk_level FROM risk_score"
```

---

# PART 9: ROUTE VERIFICATION

```bash
# List all application routes
php bin/console debug:router | findstr "app_"

# Check specific routes
php bin/console debug:router app_student_index
php bin/console debug:router app_offer_browse
php bin/console debug:router app_convention_index
php bin/console debug:router app_milestone_index
php bin/console debug:router app_risk_index
php bin/console debug:router app_defense_index
```

---

# PART 10: KNOWN LIMITATIONS

| Feature | Status | Notes |
|---------|--------|-------|
| Email sending | ❌ Not configured | Notifications are in-app only |
| PDF generation | ❌ Not implemented | Convention PDF not yet built |
| Password reset | ❌ Not implemented | No forgot password flow |
| Profile editing | ❌ Not implemented | Users can't edit own profile |
| Search & filtering | ⚠️ Partial | Only on offer browse page |
| File preview | ❌ Not implemented | Deliverable files download only |

---

## ✅ Test Completion Checklist

- [ ] All public routes tested
- [ ] All admin CRUD operations tested
- [ ] All student routes tested
- [ ] All academic supervisor routes tested
- [ ] All company supervisor routes tested
- [ ] End-to-end scenarios completed
- [ ] Error handling verified
- [ ] Database integrity confirmed
- [ ] All routes accessible and functional

**Total test items: ~150+**

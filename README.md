# Student Violation Reporting System

A simple web app for a school's **Student Council** to record student violations digitally instead of on handwritten records. Student Council members and Instructors file reports. A report from a Student Council member is reviewed by another Student Council member; a report from an Instructor is approved automatically. Only **approved** reports count as official violations.

Built with **Laravel 13**, **PostgreSQL**, **Blade** and **Bootstrap 5**.

> **Scope:** this is the basic reporting system only. Offense tracking, penalties, disciplinary actions, notifications and advanced reports are not implemented yet and need the school's official policy first.

---

## Features

| Area | What it does |
|---|---|
| **Accounts** | Login/logout, Student Council and Instructor roles, registration protected by codes, "My Profile" with profile picture and password change |
| **Dashboard** | Total, pending, approved and rejected report counts, plus recent reports (real data, Instructors see their own) |
| **Students** | Add, search (name or Student ID), view, edit, optional student photo |
| **Violation categories** | Student Council adds, edits and deactivates categories. Nothing is hard-coded: enter the official list from the Student Council |
| **Reports** | Student Council or Instructor picks one or more students, a category, category, date/time, location, description and optional evidence (JPG/PNG/PDF) |
| **Review** | Another Student Council member approves or rejects with remarks (remarks required when rejecting). Nobody can review their own report. A report can be reviewed only once. Instructor reports skip review |
| **Student history** | Every report for a student, with only approved ones counted as official violations |
| **Student Violations** | Student Council page listing every student with official violations, how many and which, with filters, **Print** and **CSV export** |

### Roles

| | Student Council | Instructor |
|---|:---:|:---:|
| Log in, edit own profile and password | yes | yes |
| Add / edit / search students | yes | yes |
| Submit violation reports | yes | yes |
| Report needs approval | yes (by another member) | no, approved automatically |
| See reports | all | own only |
| Approve / reject reports (not your own) | yes | no |
| Manage violation categories | yes | no |
| Student Violations summary (print / CSV) | yes | no |
| Manage accounts, sanctions | yes | no |

---

## Requirements

- PHP **8.3** or newer (with the `pdo_pgsql`, `mbstring`, `fileinfo` and `openssl` extensions)
- [Composer](https://getcomposer.org/)
- **PostgreSQL**
- Git
- An internet connection when using the app: Bootstrap and its icons are loaded from a CDN. No Node/npm build step is needed.

---

## Setup (after `git clone`)

The repository does **not** contain `vendor/`, the database, or your `.env` file, so each person sets those up on their own computer.

```powershell
# 1. Get the code
git clone <repository-url>
cd violation-system

# 2. Install PHP packages
composer install

# 3. Create your environment file and app key
copy .env.example .env
php artisan key:generate
```

**4. Create an empty PostgreSQL database**, for example:

```powershell
psql -U postgres -c "CREATE DATABASE violation_system;"
```

**5. Edit `.env`** and fill in your own values:

```
DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=violation_system
DB_USERNAME=postgres
DB_PASSWORD=your_password_here

# Registration codes (see "Registration" below). Make them DIFFERENT from each other.
COUNCIL_REGISTRATION_CODE=choose-a-code-for-student-council
INSTRUCTOR_REGISTRATION_CODE=choose-a-different-code-for-instructors
```

**6. Create the tables and the starter accounts, then run the app:**

```powershell
php artisan migrate
php artisan db:seed
php artisan config:clear
php artisan serve
```

Open <http://127.0.0.1:8000>.

### Starter accounts

`php artisan db:seed` creates two accounts so you can log in without registering:

| Role | Email | Password |
|---|---|---|
| Student Council | `council@example.test` | `ChangeMe123!` |
| Instructor | `instructor@example.test` | `ChangeMe123!` |

**Change these passwords (My Profile → Change Password) before using real data.** You can set a different starting password with `SEED_USER_PASSWORD` in `.env` before seeding.

### First things to do as Student Council

1. Log in as Student Council and open **Violation Categories**. Add the official list of violations from the Student Council.
2. Add students (or let instructors add them) under **Students**.
3. File reports. Student Council reports are reviewed by **another** Student Council member under **All Reports**, so register at least two Student Council accounts.

---

## Registration

`/register` lets people create their own account, but only with a **registration code** that matches the account type they pick:

| Setting in `.env` | Unlocks |
|---|---|
| `COUNCIL_REGISTRATION_CODE` | Student Council accounts |
| `INSTRUCTOR_REGISTRATION_CODE` | Instructor accounts |

- If `COUNCIL_REGISTRATION_CODE` is **empty or missing**, registration is switched off: the "Create one" link is hidden and `/register` returns 404.
- If `INSTRUCTOR_REGISTRATION_CODE` is empty, or is the same as the council code, the Instructor option is not offered.
- Keep the council code secret. Anyone who has it can create a Student Council account with full review powers.
- After changing `.env`, run `php artisan config:clear`.

---

## Files and storage

- Uploaded files (report evidence, student photos, profile pictures) are saved on the **private** disk in `storage/app/private/`. They are **not** reachable by URL; the app serves them only to people who are allowed to see them.
- **Do not run `php artisan storage:link`.** It would make private files public.
- Limits: evidence 5 MB, student photo 3 MB, profile picture 3 MB (JPG/PNG; evidence also allows PDF).
- PHP's default upload limit is small. In `php.ini` set, for example, `upload_max_filesize = 8M` and `post_max_size = 10M`, then restart the server. Run `php --ini` to find the file.
- Back up the database **and** `storage/app/private/` together.

---

## Working with Git

- Never commit `.env`. It holds database passwords and registration codes. It is already in `.gitignore`; check with `git ls-files .env` (it should print nothing).
- Everyone keeps their own `.env`. Share the codes with teammates privately, not through the repository.
- After pulling new code, run:
  ```powershell
  composer install
  php artisan migrate
  php artisan view:clear
  php artisan config:clear
  ```

---

## Troubleshooting

| Problem | Likely cause and fix |
|---|---|
| **No "Create one" link / `/register` is 404** | `COUNCIL_REGISTRATION_CODE` is not set in `.env`. Add it, then `php artisan config:clear` |
| **Instructor option missing on the register page** | `INSTRUCTOR_REGISTRATION_CODE` is empty or equals the council code |
| **`column "..." does not exist`** | A migration has not been run. `php artisan migrate` |
| **`View [...] not found`** | A Blade file is missing or misnamed. Partial files start with an underscore, for example `students/_form.blade.php` |
| **`Invalid route action: [...Controller]`** | A controller file is missing or in the wrong folder. It must be in `app/Http/Controllers/` with the same name as the class |
| **Page looks unstyled** | No internet (Bootstrap loads from a CDN), or the browser cached old CSS. Press Ctrl + F5 |
| **"The evidence/photo failed to upload"** | The file is bigger than PHP allows. Raise `upload_max_filesize` and `post_max_size` in `php.ini` |
| **403 Forbidden** | You opened a page your role is not allowed to see (for example an Instructor opening Violation Categories) |
| **Login keeps failing** | Wrong email or password, the account was deactivated, or you hit the limit of 5 attempts per minute |
| **Times are 8 hours off** | Set `'timezone' => 'Asia/Manila'` in `config/app.php`, then `php artisan config:clear`. Do this before entering real data |
| **Settings in `.env` seem ignored** | `php artisan config:clear` |

---

## Project layout (main files)

```
app/
  Http/Controllers/        Auth/, Dashboard, Student, ViolationCategory,
                           ViolationReport, ViolationReportReview,
                           StudentViolation, Profile
  Http/Middleware/EnsureUserHasRole.php     role check used in routes
  Http/Requests/           validation for each form
  Models/                  User, Student, ViolationCategory, ViolationReport
  Policies/ViolationReportPolicy.php        who may open a report and its evidence
config/registration.php    registration codes
database/migrations/       users, students, violation_categories, violation_reports, photos
database/seeders/          starter Student Council and Instructor accounts
resources/views/           layouts/, auth/, dashboard, students/, categories/,
                           reports/, violations/, profile/
routes/web.php             all routes, grouped by role
public/css/app.css         maroon and gold theme
public/js/student-picker.js  student search on the report form
```

---

## Data privacy

This system stores students' personal information, including names, Student IDs and photos, and Student Council and Instructor accounts. Follow your school's rules on collecting and keeping this data and on who may see it. The app limits access by role, but the school decides what it may collect.

---

## Not included yet

Offense tracking and counting rules, penalties and disciplinary actions, notifications and advanced reports. These depend on the Student Council's official policy and will be added later.
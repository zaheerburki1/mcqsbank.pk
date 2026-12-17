# PAKMCQSBANK.P

A Laravel 13 site for Pakistan competitive exam MCQ practice.

## Included

- Responsive home page, searchable All MCQs, subject collections, and exam collections.
- Admin sign-in and protected create, edit, publish, and delete workflows for MCQs.
- SQLite-ready schema for users, subjects, examinations, and questions.
- Public pages show answer choices while withholding answer keys and explanations.

## Run locally

Requirements: PHP 8.3+ and Composer. Node.js/npm is optional; the initial interface uses inline CSS.

```powershell
Copy-Item .env.example .env
php artisan key:generate
php artisan migrate --seed
php artisan serve
```

Open http://127.0.0.1:8000.

Seeded local administrator:

- Email: `admin@pakmcqsbank.pk`
- Password: `ChangeMe123!`

Change this password before deploying. Admin routes require an authenticated user with the `admin` role.

To use MySQL, set `DB_CONNECTION=mysql` and configure the database host, name, username, and password in `.env`, then run migrations and seeders.

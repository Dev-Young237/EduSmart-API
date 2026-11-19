# EduSmart AI — Backend API

> Laravel 11 REST API | PostgreSQL | Google Gemini AI | Cloudflare R2 | Render

---

## Architecture

| Layer | Technology | Host |
|-------|-----------|------|
| Backend API | Laravel 11 | Render |
| Database | PostgreSQL | Render Managed DB |
| File Storage | Cloudflare R2 | Cloudflare |
| AI Provider | Google Gemini API (`gemini-2.5-flash`) | Google AI |
| Auth | Laravel Sanctum (Bearer tokens) | — |
| RBAC | Spatie Permission | — |

---

## User Roles

| Role | Description |
|------|-------------|
| `super_admin` | Full platform control — user management, AI monitoring, settings |
| `academic_admin` | Content management — subjects, past papers, questions |
| `student` | Learning — AI Tutor, past papers, exam simulator, analytics |

---

## Quick Start (Local Development)

### Prerequisites
- PHP 8.2+
- Composer
- PostgreSQL 15+
- A Google AI Studio API key

```bash
# 1. Clone the repository
git clone https://github.com/Dev-Young237/EduSmart-API.git
cd EduSmart-API

# 2. Install dependencies
composer install

# 3. Configure environment
cp .env.example .env
php artisan key:generate

# 4. Edit .env — set your database credentials and API keys:
#    DB_DATABASE, DB_USERNAME, DB_PASSWORD
#    GEMINI_API_KEY
#    CLOUDFLARE_R2_* (optional for local dev — use 'local' disk instead)

# 5. Run migrations and seed
php artisan migrate --seed

# 6. Start the server
php artisan serve
```

API will be available at: `http://localhost:8000/api/v1/health`

---

## Demo Accounts (local development only)

| Role | Email | Password |
|------|-------|----------|
| Super Admin | admin@edusmart.cm | EduSmart@2026! |
| Academic Admin | academic@edusmart.cm | EduSmart@2026! |
| Student | student@edusmart.cm | EduSmart@2026! |

> ⚠️ Demo accounts are only created when `APP_ENV=local`. Never seeded in production.

---

## API Endpoints

### Public
| Method | Endpoint | Description |
|--------|----------|-------------|
| GET | `/api/v1/health` | Health check |
| POST | `/api/v1/auth/register` | Student registration |
| POST | `/api/v1/auth/login` | Login (returns Bearer token) |
| POST | `/api/v1/auth/logout` | Logout (invalidates token) |
| POST | `/api/v1/auth/forgot-password` | Request password reset |
| POST | `/api/v1/auth/reset-password` | Reset password with token |
| POST | `/api/v1/auth/verify-email` | Verify email address |
| GET | `/api/v1/subjects` | List all subjects (public) |
| GET | `/api/v1/exam-systems` | List exam systems |

### Student (requires Bearer token + `student` role)
| Method | Endpoint | Description |
|--------|----------|-------------|
| GET | `/api/v1/user` | Get own profile |
| PUT | `/api/v1/user` | Update own profile |
| POST | `/api/v1/ai/chat` | AI Tutor chat message |
| GET | `/api/v1/ai/conversations` | List conversation history |
| GET | `/api/v1/past-papers` | Browse published papers |
| GET | `/api/v1/past-papers/{id}/download` | Get presigned download URL |

### Academic Admin (+ `academic_admin` role)
| Method | Endpoint | Description |
|--------|----------|-------------|
| POST | `/api/v1/academic/past-papers` | Upload past paper to R2 |
| PATCH | `/api/v1/academic/past-papers/{id}/publish` | Toggle publish |
| DELETE | `/api/v1/academic/past-papers/{id}` | Delete paper + R2 file |

### Super Admin (+ `super_admin` role)
| Method | Endpoint | Description |
|--------|----------|-------------|
| GET | `/api/v1/admin/users` | List all users |
| PATCH | `/api/v1/admin/users/{id}/suspend` | Suspend user |
| POST | `/api/v1/admin/admins` | Create Academic Admin |
| GET | `/api/v1/admin/ai/usage` | AI usage stats |

---

## AI Integration

- **Provider:** Google Gemini (`gemini-2.5-flash` by default)
- **To change model:** Set `GEMINI_MODEL=gemini-3.8-flash` in `.env` — no code changes
- **To add a new provider:** Implement `App\Services\AI\AIProviderInterface`, update `AppServiceProvider`
- **Rate limit:** 20 AI requests per user per hour (configurable via `AI_RATE_LIMIT_PER_USER_PER_HOUR`)
- **API key:** Never exposed to frontend — stored only in backend `.env`

---

## Running Tests

```bash
# Run all PestPHP tests
php artisan test

# Run specific test file
php artisan test tests/Feature/Auth/AuthTest.php

# With coverage (requires Xdebug)
php artisan test --coverage
```

---

## Deployment to Render

1. Push to `Dev-Young237/EduSmart-API` on GitHub
2. In Render dashboard: **New → Blueprint** → connect repo → `render.yaml` auto-detected
3. Set sensitive env variables in Render dashboard:
   - `GEMINI_API_KEY`
   - `CLOUDFLARE_R2_ACCESS_KEY_ID`
   - `CLOUDFLARE_R2_SECRET_ACCESS_KEY`
   - `CLOUDFLARE_R2_ENDPOINT`
   - `FRONTEND_URL` (Vercel frontend URL)
4. Deploy — migrations run automatically

---

## Related Repository

**Frontend:** [Dev-Young237/EduSmart-AI](https://github.com/Dev-Young237/EduSmart-AI) — React + Vite → Vercel

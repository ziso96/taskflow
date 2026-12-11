# TaskFlow — Kanban project manager (Laravel 12 + Vue 3)

[![tests](https://github.com/ziso96/taskflow/actions/workflows/tests.yml/badge.svg)](https://github.com/ziso96/taskflow/actions/workflows/tests.yml)
[![lint](https://github.com/ziso96/taskflow/actions/workflows/lint.yml/badge.svg)](https://github.com/ziso96/taskflow/actions/workflows/lint.yml)

A full-stack task manager for small teams: projects, a drag-and-drop Kanban board, members and a personal dashboard. Built with **Laravel 12**, **Inertia.js**, **Vue 3 + TypeScript** and **Tailwind CSS**.

![Kanban board](docs/board.png)

| Dashboard | Task dialog |
|---|---|
| ![Dashboard](docs/dashboard.png) | ![Edit task](docs/task-dialog.png) |

## Features

- **Kanban board** with four columns (To do, In progress, Review, Done). Drag cards to reorder them or change their status. The board updates instantly (optimistic UI) and the server renumbers both columns in one transaction.
- **Projects and members.** The owner invites existing users by e-mail and can remove them; their tasks become unassigned.
- **Tasks** with priority, due date, assignee and description. Overdue tasks are highlighted.
- **Filters** on the board: text search, assignee ("me", "unassigned", a person), priority and "overdue only".
- **Dashboard** with open, overdue and done-this-week counts, your own open tasks and project progress.
- Light and dark theme, keyboard access (Enter opens a card), accessible labels.

## Under the hood

| Area | How |
|---|---|
| Authorisation | `ProjectPolicy` and `TaskPolicy`: members work on the board; only the owner deletes the project or manages members |
| Validation | Form requests with enum rules (`TaskStatus`, `TaskPriority`); an assignee must be a member of that project |
| Ordering | `App\Actions\MoveTask` places a task at an index and renumbers the affected columns inside a DB transaction |
| Data | Eloquent models, relations, factories and a demo seeder; `completed_at` follows the status automatically |
| Front end | Inertia pages in `resources/js/pages`, typed props, shadcn-vue style components, HTML5 drag and drop |
| Quality | 45 feature tests (PHPUnit), Laravel Pint, ESLint, Prettier and `vue-tsc` type checks in GitHub Actions |

## Run it locally

Requirements: PHP 8.2+, Composer, Node.js 20+. The default database is SQLite, so nothing else is needed.

```bash
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate --seed      # demo data
npm install && npm run build
php artisan serve               # http://localhost:8000
```

### Demo account

| | |
|---|---|
| Email | `demo@taskflow.test` |
| Password | `password` |

The seeder creates it, and the login page shows it with a **"Log in as demo user"** button while it exists. Set `APP_DEMO=false` in `.env` to hide it on a real installation.

Run the tests with `php artisan test`.

## Project structure

```
app/Actions/MoveTask.php           board ordering logic
app/Enums/                         TaskStatus, TaskPriority
app/Http/Controllers/              Dashboard, Project, ProjectMember, Task
app/Policies/                      who may do what
resources/js/pages/projects/       Index.vue (projects), Show.vue (board)
resources/js/components/board/     TaskCard, TaskDialog, MembersDialog, ProjectDialog
tests/Feature/Projects/            project, task and move tests
```

## License

[MIT](LICENSE) © Zülfü İsayev

# XeonFinancePHP Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Build XeonFinancePHP, a multi-user personal finance web application in native PHP 8.2 (MVC & OOP), MariaDB 10.4, Vanilla JS, and custom CSS with a responsive Neobank-inspired yellow identity and full accounting integrity.

**Architecture:** Zero-dependency native PHP 8.2 MVC with a PSR-4 autoloader and Front Controller (`public/index.php`), separating HTTP handling (`Controllers`), transactional business rules (`Services`), PDO data access (`Repositories`), and escaped server-rendered templates (`Views`). All monetary amounts are stored as `BIGINT` whole Rupiah values and mutated inside `PDO::beginTransaction()` with `SELECT ... FOR UPDATE` row locks.

**Tech Stack:** PHP 8.2.12 (XAMPP), MariaDB 10.4.32 (PDO), HTML5, custom CSS with design tokens, modular Vanilla JS, pure inline SVG icons & charts.

**Spec:** [2026-12-30-xeonfinancephp-design.md](file:///D:/Xampp/htdocs/XeonFinancePHP/docs/superpowers/specs/2026-12-30-xeonfinancephp-design.md)

## Global Constraints

- Runtime: XAMPP PHP 8.2.12 (`D:\Xampp\php\php.exe`) and MariaDB 10.4.32 (`D:\Xampp\mysql\bin\mysql.exe`); zero Composer or Node.js build dependencies.
- Offline-ready: No mandatory CDN scripts/styles; Google Fonts (`Plus Jakarta Sans`) is progressive enhancement only with system sans fallback; charts are pure SVG.
- Monetary integrity: All IDR amounts stored as `BIGINT` (integer Rupiah, no floats).
- Security: PDO prepared statements (`ATTR_EMULATE_PREPARES => false`), `password_hash`/`password_verify`, `HttpOnly` + `SameSite=Lax` sessions, `session_regenerate_id(true)` on login/register, CSRF validation on every `POST`, `e()` HTML escaping on all view outputs, strict `user_id` scoping on every query.
- Anti-AI-Slop UI (`DESIGN.md`): Warm alabaster `#FAF9F5` + white `#FFFFFF` surfaces, charcoal ink `#141413` (>15:1 contrast), Neobank yellow `#FFCC00` always paired with `#141413` text (never yellow text on white or white text on yellow), dial `ENERGY 2 / RHYTHM 2 / MOTION 1`, tabular-nums for all currency figures, no em-dash (`—`) in UI text, no decorative emoji in UI chrome, real empty/loading/error states, 44px minimum mobile tap targets, visible keyboard focus, `Escape` closes modals.

## Review Focus

1. **Cross-user IDOR on referenced IDs:** Submitting a transaction, transfer, budget, goal contribution, or debt payment referencing another user's `account_id`, `target_account_id`, or `category_id` must be rejected with a validation/authorization error and leave all balances untouched.
2. **Archived account mutation:** Attempting to record a transaction, transfer, goal deposit/withdrawal, or debt payment using an archived account (`is_archived = 1`) must be rejected.
3. **Self-transfer & invalid amounts:** Creating a transfer with `account_id === target_account_id`, or submitting `amount <= 0` / malformed currency strings, must fail validation cleanly without DB mutation.
4. **Reversal causing negative balance:** Editing or deleting a manual `income` transaction whose funds were already spent (so reverting it would push `account.current_balance < 0`) must roll back atomically and return a clear error.
5. **CSV formula injection:** Exporting transactions whose `note` or `category_name` begins with `=`, `+`, `-`, or `@` must prefix the cell with a single quote (`'`) so spreadsheet apps never evaluate formulas.

---

### Task 1: Foundation, Database Schema, Core MVC Infrastructure & Test Harness

**Files:**
- Create: `config/app.php`, `config/database.php`
- Create: `database/schema.sql`, `database/setup.php`
- Create: `.htaccess`, `public/.htaccess`, `public/index.php`
- Create: `app/Core/Autoloader.php`, `app/Core/Database.php`, `app/Core/Session.php`, `app/Core/Csrf.php`, `app/Core/Request.php`, `app/Core/Response.php`, `app/Core/Router.php`, `app/Core/Validator.php`, `app/Core/View.php`, `app/Core/Auth.php`, `app/Core/Format.php`
- Create: `tests/TestRunner.php`, `tests/run.php`, `tests/CoreTest.php`

**Interfaces:**
- Produces:
  - `App\Core\Database::connect(array $config): \PDO`
  - `App\Core\Router::get(string $path, callable|array $handler): void`, `post(string $path, callable|array $handler): void`, `dispatch(Request $request): void`
  - `App\Core\Request::method(): string`, `path(): string`, `input(string $key, mixed $default = null): mixed`, `query(string $key, mixed $default = null): mixed`, `allPost(): array`, `allQuery(): array`
  - `App\Core\Response::redirect(string $path): never`, `json(array $data, int $status = 200): never`, `csv(string $filename, array $headers, array $rows): never`
  - `App\Core\Session::start(): void`, `get(string $key, mixed $default = null): mixed`, `set(string $key, mixed $value): void`, `flash(string $type, string $message): void`, `consumeFlashes(): array`
  - `App\Core\Csrf::token(): string`, `verify(?string $token): bool`, `field(): string`
  - `App\Core\Auth::id(): ?int`, `check(): bool`, `login(int $userId, string $name, string $email): void`, `logout(): void`, `requireGuest(): void`, `requireAuth(): int`
  - `App\Core\Format::rupiah(int $amount, bool $withSign = false): string`, `parseRupiah(string|int $raw): ?int`, `dateId(string $ymd): string`, `e(?string $value): string`, `csvSafe(string $value): string`
  - `App\Core\View::render(string $template, array $data = [], ?string $layout = 'layouts/app'): void`

- [ ] **Step 1: Write `tests/TestRunner.php`, `tests/CoreTest.php`, and `tests/run.php`**
  Tests assert:
  - `Format::rupiah(1500000)` returns `'Rp1.500.000'` and `Format::rupiah(-25000, true)` returns `'-Rp25.000'`.
  - `Format::parseRupiah('1.500.000') === 1500000`, `Format::parseRupiah('Rp 250.000') === 250000`, `Format::parseRupiah('-100') === null`, `Format::parseRupiah('abc') === null`.
  - `Format::csvSafe('=SUM(A1)') === "'=SUM(A1)"` and `Format::csvSafe('Belanja') === 'Belanja'`.
  - `Csrf::verify(Csrf::token()) === true` and `Csrf::verify('wrong') === false`.
  - `Router` matches static routes (`/accounts`) and dynamic parameters (`/accounts/{id}/edit` -> `$params['id'] === '42'`).
- [ ] **Step 2: Run test to verify it fails**
  Run: `& "D:\Xampp\php\php.exe" tests/run.php`
  Expected: FAIL (classes not found).
- [ ] **Step 3: Create `config/app.php`, `config/database.php`, `database/schema.sql`, `database/setup.php`, `.htaccess`, `public/.htaccess`, `public/index.php`, and all `app/Core/*` classes**
  - `database/schema.sql` implements all 7 tables from spec Section 5.2 (`users`, `accounts`, `categories`, `transactions`, `budgets`, `savings_goals`, `debts`) with InnoDB, `utf8mb4_unicode_ci`, `BIGINT` amounts, foreign keys, and indexes.
  - `database/setup.php` creates both `xeon_finance` and `xeon_finance_test` databases (accepting optional `--test-only` flag) and applies `schema.sql`.
  - `public/index.php` registers `App\` PSR-4 autoloader, loads config, starts session, and dispatches `Router` (supporting both XAMPP subfolder `/XeonFinancePHP/public/...` and `php -S` root `/` via base-path normalization).
- [ ] **Step 4: Run `database/setup.php` (if MariaDB is running) and `tests/run.php`**
  Run: `& "D:\Xampp\php\php.exe" tests/run.php`
  Expected: PASS for all `CoreTest` assertions.

---

### Task 2: Design System (`DESIGN.md`), Layouts, Responsive Shell & Anti-AI-Slop CSS/JS

**Files:**
- Create: `DESIGN.md`
- Create: `public/assets/css/tokens.css`, `public/assets/css/base.css`, `public/assets/css/layout.css`, `public/assets/css/components.css`, `public/assets/css/print.css`
- Create: `public/assets/js/app.js`, `public/assets/js/currency-input.js`, `public/assets/js/modals.js`
- Create: `app/Views/layouts/app.php`, `app/Views/layouts/auth.php`
- Create: `app/Views/partials/sidebar.php`, `app/Views/partials/bottom-nav.php`, `app/Views/partials/flash.php`, `app/Views/partials/icons.php`
- Create: `app/Views/errors/404.php`

**Interfaces:**
- Produces:
  - `app/Views/partials/icons.php`: helper `icon(string $name, int $size = 20): string` returning clean inline SVG (1.75px stroke, `aria-hidden="true"`).
  - `app/Views/layouts/app.php`: expects `$title`, `$activeNav`, `$content`, `$user` (`name`, `email`).
  - `app/Views/layouts/auth.php`: expects `$title`, `$content`.
  - `data-currency-input` attribute handled by `currency-input.js` (formats visual input with Indonesian thousand separator `.` while syncing clean integer to hidden input or stripping dots on submit).
  - `data-modal-open="<id>"` / `data-modal-close` handled by `modals.js` (closes on `Escape` and backdrop click, restores focus).

- [ ] **Step 1: Write `DESIGN.md`**
  Document the exact Design Read (`ENERGY 2 / RHYTHM 2 / MOTION 1`), palette with WCAG AA contrast ratios, `Plus Jakarta Sans` + `tabular-nums` rationale, elevation/radius rules, and one-line R-31 justification for every visual decision.
- [ ] **Step 2: Create CSS architecture (`tokens.css`, `base.css`, `layout.css`, `components.css`, `print.css`)**
  - Mobile-first breakpoints (`< 768px` bottom nav + single column, `>= 1024px` 240px sidebar + asymmetric main grids).
  - All interactive controls >= 44px touch target on mobile; clear `:focus-visible` ring (`2px solid #141413` with `#FFCC00` offset).
  - Curated account card accents (`yellow`, `charcoal`, `emerald`, `cobalt`, `terracotta`) each with verified >= 4.5:1 text contrast.
  - `print.css` hides sidebar, bottom-nav, and action buttons for clean Print-to-PDF reports.
- [ ] **Step 3: Create JS modules (`currency-input.js`, `modals.js`, `app.js`) and PHP layout/partial Views**
  - Verify no em-dash (`—`) or decorative emoji exists in any view/partial copy.
- [ ] **Step 4: Syntax-check all PHP views with `php -l`**
  Run: `Get-ChildItem -Recurse app/Views -Filter *.php | ForEach-Object { & "D:\Xampp\php\php.exe" -l $_.FullName }`
  Expected: No syntax errors detected.

---

### Task 3: Authentication, Profile & Default Category Seeding

**Files:**
- Create: `app/Repositories/UserRepository.php`, `app/Repositories/CategoryRepository.php`
- Create: `app/Services/AuthService.php`, `app/Services/CategoryService.php`
- Create: `app/Controllers/AuthController.php`, `app/Controllers/ProfileController.php`, `app/Controllers/CategoryController.php`
- Create: `app/Views/auth/login.php`, `app/Views/auth/register.php`, `app/Views/profile/index.php`
- Create: `tests/AuthAndCategoryTest.php`
- Modify: `tests/run.php`

**Interfaces:**
- Produces:
  - `AuthService::register(string $name, string $email, string $password, string $passwordConfirm): array` (`['ok' => bool, 'user' => ?array, 'errors' => array]`)
  - `AuthService::authenticate(string $email, string $password): array`
  - `AuthService::updateProfile(int $userId, string $name, string $email): array`
  - `AuthService::changePassword(int $userId, string $currentPassword, string $newPassword, string $confirm): array`
  - `CategoryService::seedDefaults(int $userId): void` (5 income + 10 expense categories per spec 5.3)
  - `CategoryService::listByUser(int $userId, ?string $type = null): array`
  - `CategoryService::findByNameAndType(int $userId, string $name, string $type): ?array`
  - `CategoryService::create(int $userId, string $name, string $type): array`
  - `CategoryService::delete(int $userId, int $categoryId): array` (blocks `is_default = 1`)

- [ ] **Step 1: Write `tests/AuthAndCategoryTest.php`**
  Tests assert:
  - Registering a new user hashes password (`password_verify` true), rejects duplicate email, and seeds exactly 15 default categories (5 `income`, 10 `expense`).
  - Logging in with wrong password fails; valid password returns user row.
  - Deleting a default category (`is_default = 1`) is rejected; creating and deleting a custom category succeeds; deleting another user's category fails.
- [ ] **Step 2: Run tests to verify failure**
  Run: `& "D:\Xampp\php\php.exe" tests/run.php`
  Expected: FAIL (`AuthService` / `CategoryService` not found).
- [ ] **Step 3: Implement `UserRepository`, `CategoryRepository`, `AuthService`, `CategoryService`, `AuthController`, `ProfileController`, `CategoryController`, and Views (`auth/login.php`, `auth/register.php`, `profile/index.php`)**
  - `ProfileController` hosts profile edit, password change, and custom category management in one clean Settings/Profile page.
- [ ] **Step 4: Run tests to verify pass**
  Run: `& "D:\Xampp\php\php.exe" tests/run.php`
  Expected: PASS for `CoreTest` and `AuthAndCategoryTest`.

---

### Task 4: Multi-Account / Wallet Management (Add Bank, Edit, Adjust Balance, Archive)

**Files:**
- Create: `app/Repositories/AccountRepository.php`
- Create: `app/Services/AccountService.php`
- Create: `app/Controllers/AccountController.php`
- Create: `app/Views/accounts/index.php`, `app/Views/accounts/form.php`
- Create: `tests/AccountTest.php`
- Modify: `tests/run.php`

**Interfaces:**
- Produces:
  - `AccountRepository::findByIdForUser(int $accountId, int $userId, bool $forUpdate = false): ?array`
  - `AccountRepository::listForUser(int $userId, bool $includeArchived = false): array`
  - `AccountRepository::updateBalance(int $accountId, int $newBalance): void`
  - `AccountService::create(int $userId, array $data): array`
  - `AccountService::update(int $userId, int $accountId, array $data): array`
  - `AccountService::adjustBalance(int $userId, int $accountId, int $targetBalance, string $note): array` (atomic update + `adjustment` transaction)
  - `AccountService::archive(int $userId, int $accountId): array` (blocks if `current_balance !== 0`)
  - `AccountService::restore(int $userId, int $accountId): array`

- [ ] **Step 1: Write `tests/AccountTest.php`**
  Tests assert:
  - Creating "BRI Utama" (`type='bank'`, `initial_balance=1000000`) sets `current_balance=1000000`.
  - Archiving an account with `current_balance = 1000000` is rejected.
  - Adjusting balance from `1000000` to `1250000` updates `current_balance` to `1250000` and inserts an `adjustment` transaction with `amount = 250000`.
  - Adjusting balance to `0` then archiving succeeds (`is_archived = 1`).
  - User B cannot view, edit, adjust, or archive User A's account.
- [ ] **Step 2: Run tests to verify failure**
  Run: `& "D:\Xampp\php\php.exe" tests/run.php`
  Expected: FAIL (`AccountService` not found).
- [ ] **Step 3: Implement `AccountRepository`, `AccountService`, `AccountController`, and Views (`accounts/index.php`, `accounts/form.php`)**
  - `accounts/index.php` displays visual Neobank-inspired account cards grouped by active vs archived, with clear empty state ("Belum ada rekening. Tambahkan rekening bank, e-wallet, atau tunai pertama Anda."), modal/action for "Sesuaikan Saldo", edit, and archive.
- [ ] **Step 4: Run tests to verify pass**
  Run: `& "D:\Xampp\php\php.exe" tests/run.php`
  Expected: PASS for all tests including `AccountTest`.

---

### Task 5: Atomic Transactions (Income, Expense, Transfer, Edit/Delete, Filter)

**Files:**
- Create: `app/Repositories/TransactionRepository.php`
- Create: `app/Services/TransactionService.php`
- Create: `app/Controllers/TransactionController.php`
- Create: `app/Views/transactions/index.php`, `app/Views/transactions/form.php`
- Create: `tests/TransactionTest.php`
- Modify: `tests/run.php`

**Interfaces:**
- Consumes: `AccountRepository`, `CategoryRepository`
- Produces:
  - `TransactionService::create(int $userId, array $data): array`
  - `TransactionService::update(int $userId, int $txId, array $data): array`
  - `TransactionService::delete(int $userId, int $txId): array`
  - `TransactionService::listFiltered(int $userId, array $filters, int $page = 1, int $perPage = 20): array` (`['items' => array, 'total' => int, 'page' => int, 'pages' => int]`)

- [ ] **Step 1: Write `tests/TransactionTest.php`**
  Tests assert:
  - `income` (+500.000) and `expense` (-150.000) update `current_balance` atomically.
  - `expense` exceeding `current_balance` is rejected; balance unchanged.
  - `transfer` between BRI and GoPay deducts BRI and credits GoPay atomically; self-transfer (`account_id === target_account_id`) is rejected.
  - Review Focus #1: Using another user's `account_id` or `category_id` is rejected.
  - Review Focus #2: Recording a transaction on an archived account is rejected.
  - Review Focus #3: `amount <= 0` is rejected.
  - Review Focus #4: Editing/deleting a manual `income` whose funds were already spent (would make balance `< 0`) is rejected atomically; valid edit/delete rolls back old effect and applies new effect accurately.
  - Direct edit/delete of `reference_type = 'goal'` or `'debt'` transaction is rejected.
- [ ] **Step 2: Run tests to verify failure**
  Run: `& "D:\Xampp\php\php.exe" tests/run.php`
  Expected: FAIL (`TransactionService` not found).
- [ ] **Step 3: Implement `TransactionRepository`, `TransactionService`, `TransactionController`, and Views (`transactions/index.php`, `transactions/form.php`)**
  - Lock accounts in deterministic ascending ID order (`ORDER BY id ASC FOR UPDATE`) during transfers/edits to prevent deadlocks.
  - `transactions/index.php` includes working filters (type, account, category, date range, search keyword), pagination, distinct empty state vs no-search-match state, and quick "+ Catat Transaksi" action.
- [ ] **Step 4: Run tests to verify pass**
  Run: `& "D:\Xampp\php\php.exe" tests/run.php`
  Expected: PASS for all tests including `TransactionTest`.

---

### Task 6: Monthly Budgets, Savings Goals & Debts/Receivables

**Files:**
- Create: `app/Repositories/BudgetRepository.php`, `app/Repositories/GoalRepository.php`, `app/Repositories/DebtRepository.php`
- Create: `app/Services/BudgetService.php`, `app/Services/GoalService.php`, `app/Services/DebtService.php`
- Create: `app/Controllers/BudgetController.php`, `app/Controllers/GoalController.php`, `app/Controllers/DebtController.php`
- Create: `app/Views/budgets/index.php`, `app/Views/goals/index.php`, `app/Views/debts/index.php`
- Create: `tests/PlanningModulesTest.php`
- Modify: `tests/run.php`

**Interfaces:**
- Consumes: `AccountRepository`, `CategoryRepository`, `TransactionRepository`
- Produces:
  - `BudgetService::upsert(int $userId, int $categoryId, string $month, int $limitAmount): array`
  - `BudgetService::listForMonth(int $userId, string $month): array` (each row includes `spent_amount`, `remaining_amount`, `percent`, `status`: `safe`|`warning`|`exceeded`)
  - `BudgetService::delete(int $userId, int $budgetId): array`
  - `GoalService::create(int $userId, array $data): array`
  - `GoalService::contribute(int $userId, int $goalId, int $accountId, int $amount, string $date, string $note): array`
  - `GoalService::withdraw(int $userId, int $goalId, int $accountId, int $amount, string $date, string $note): array`
  - `GoalService::delete(int $userId, int $goalId): array` (blocks if `current_amount > 0`)
  - `DebtService::create(int $userId, array $data): array`
  - `DebtService::recordPayment(int $userId, int $debtId, int $accountId, int $amount, string $date, string $note): array`
  - `DebtService::cancelPayment(int $userId, int $debtId, int $transactionId): array`
  - `DebtService::delete(int $userId, int $debtId): array` (blocks if `paid_amount > 0`)

- [ ] **Step 1: Write `tests/PlanningModulesTest.php`**
  Tests assert:
  - Budget calculates actual `expense` for `category_id` + `month`, flags `warning` at 80% and `exceeded` > 100%, ignores `transfer`/`adjustment`.
  - Goal contribution deducts account, increases `goal.current_amount`, creates `expense` tx (`reference_type='goal'`, category `Tabungan`), marks `completed` when reaching target.
  - Goal withdrawal credits account, reduces `goal.current_amount`, creates `income` tx (`reference_type='goal'`), reverts `completed` to `active`; deleting goal with `current_amount > 0` fails; deleting at `0` succeeds.
  - Debt payment (`payable`) deducts account, creates `expense` tx (`reference_type='debt'`, category `Cicilan & Utang`), updates status `partial`/`settled`, rejects overpayment (`paid + amount > principal`).
  - Debt payment cancellation restores account balance, removes tx, reverts status accurately; deleting debt with `paid_amount > 0` fails.
- [ ] **Step 2: Run tests to verify failure**
  Run: `& "D:\Xampp\php\php.exe" tests/run.php`
  Expected: FAIL (planning services not found).
- [ ] **Step 3: Implement Repositories, Services, Controllers, and Views for Budgets, Goals, and Debts**
  - Sidebar item `Target & Utang` routes cleanly to `/goals` with top segmented tabs switching between `Target Tabungan` (`/goals`) and `Utang & Piutang` (`/debts`) so both are 1 click away without cluttering the 6-item navigation.
- [ ] **Step 4: Run tests to verify pass**
  Run: `& "D:\Xampp\php\php.exe" tests/run.php`
  Expected: PASS for all tests including `PlanningModulesTest`.

---

### Task 7: Dashboard, Reports, Pure-SVG Charts, CSV Export & Print-to-PDF

**Files:**
- Create: `app/Services/ReportService.php`
- Create: `app/Controllers/DashboardController.php`, `app/Controllers/ReportController.php`
- Create: `app/Views/dashboard/index.php`, `app/Views/reports/index.php`
- Create: `public/assets/js/charts.js`
- Create: `tests/ReportTest.php`
- Modify: `tests/run.php`

**Interfaces:**
- Consumes: `AccountRepository`, `TransactionRepository`, `BudgetService`, `GoalRepository`, `DebtRepository`
- Produces:
  - `ReportService::dashboardSummary(int $userId, string $month): array` (`net_worth`, `accounts_total`, `goals_total`, `month_income`, `month_expense`, `month_net`, `prev_month_income`, `prev_month_expense`, `income_delta_pct` `?float`, `expense_delta_pct` `?float`)
  - `ReportService::sixMonthCashflow(int $userId, string $endMonth): array`
  - `ReportService::expenseByCategory(int $userId, string $month): array`
  - `ReportService::exportTransactionsCsv(int $userId, array $filters): array` (`['headers' => array, 'rows' => array]`)

- [ ] **Step 1: Write `tests/ReportTest.php`**
  Tests assert:
  - `net_worth === active_accounts_sum + savings_goals_sum` (archived accounts excluded; depositing into a goal keeps `net_worth` unchanged).
  - `month_income` and `month_expense` exclude `transfer` and `adjustment`.
  - `income_delta_pct` is `null` when previous month has `0` income (no fabricated delta).
  - Review Focus #5: CSV export sanitizes notes beginning with `=`, `+`, `-`, `@`.
- [ ] **Step 2: Run tests to verify failure**
  Run: `& "D:\Xampp\php\php.exe" tests/run.php`
  Expected: FAIL (`ReportService` not found).
- [ ] **Step 3: Implement `ReportService`, `DashboardController`, `ReportController`, `charts.js`, and Views (`dashboard/index.php`, `reports/index.php`)**
  - Dashboard layout follows spec Section 6: Neobank yellow+charcoal Net Worth hero card with breakdown + quick actions (`Catat Transaksi`, `Transfer`), horizontal account cards strip, current-month cashflow strip with honest period label, and 2-column asymmetric bottom area (Recent Transactions + Critical Budgets & Active Goals).
  - Reports page renders pure SVG 6-month grouped bar chart (with labeled axes & Rupiah tooltips) and category expense breakdown bars, plus `Unduh CSV` and `Cetak / Simpan PDF` (`window.print()`).
- [ ] **Step 4: Run tests to verify pass**
  Run: `& "D:\Xampp\php\php.exe" tests/run.php`
  Expected: PASS for all tests including `ReportTest`.

---

### Task 8: Route Wiring, Live HTTP Verification & Anti-AI-Slop Delivery Gate

**Files:**
- Modify: `public/index.php` (register all routes for auth, dashboard, accounts, transactions, budgets, goals, debts, reports, profile, categories)

- [ ] **Step 1: Register all routes and middleware checks in `public/index.php`**
  Verify every navigation link in `sidebar.php`, `bottom-nav.php`, and all views maps to an active route (R-24, R-26).
- [ ] **Step 2: Run full PHP CLI test suite against `xeon_finance_test`**
  Run: `& "D:\Xampp\php\php.exe" tests/run.php`
  Expected: 100% PASS, 0 failures.
- [ ] **Step 3: Live HTTP smoke test via PHP built-in server**
  Start `php -S 127.0.0.1:8088 -t public`, exercise GET `/login`, `/register`, POST register -> redirect `/`, GET `/accounts`, `/transactions`, `/budgets`, `/goals`, `/debts`, `/reports`, `/profile`, verify HTTP 200 and zero PHP notices/warnings/errors, then stop the server.
- [ ] **Step 4: Run Anti-AI-Slop Delivery Gate audit**
  Check every view & CSS/JS file for: zero em-dash (`—`) in UI copy, zero decorative emoji, contrast >= 4.5:1, no dead links/buttons, complete empty/error states, keyboard focus & Escape modal close, and produce the PASS/FAIL report.

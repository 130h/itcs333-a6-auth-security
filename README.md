# ITCS333 — Assignment 6: Sessions, Authentication & Security (2.5%)

Build a small secure area: **registration, login, logout, and a protected dashboard**, with hashed passwords, session hardening, and a CSRF token.

## Learning outcomes
CILO 4 — sessions, cookies, password hashing, authentication, CSRF protection.

## Layout
```
public/register.php   # registration (hashes password, stores user)
public/login.php      # login (verifies, starts session)
public/logout.php     # destroys session
public/dashboard.php  # PROTECTED page (requires login)
src/users.php         # user storage helpers (SQLite, PROVIDED schema)
src/csrf.php          # CSRF token helpers (you implement)
```

## Requirements (graded — see rubric)
1. **Registration** stores the password with `password_hash()` (never plaintext).
2. **Login** with correct credentials establishes a session; wrong credentials rejected.
3. **Session ID is regenerated** on successful login (`session_regenerate_id(true)`).
4. **Protected page**: anonymous visitors are redirected (302) to login; logged-in users see the dashboard.
5. **Logout** destroys the session; the protected page is then inaccessible.
6. **CSRF**: the login/registration POST includes a token; POSTs without a valid token are rejected.
7. **Passwords never appear** in any response body.

## Rubric (100 points = 2.5%)
| # | Check | Points |
|---|---|---|
| 1 | Registration stores a **hashed** password | 20 |
| 2 | Login works; wrong credentials rejected | 20 |
| 3 | Session ID regenerated after login | 15 |
| 4 | Protected page: anonymous→302, authenticated→200 | 15 |
| 5 | Logout destroys session | 10 |
| 6 | CSRF token required on POST | 10 |
| 7 | Passwords never returned in responses | 10 |

## How to work
Fork → enable Actions → clone → implement the pages → push → submit fork URL in Blackboard (Sunday 23:59, Week 12).

## Run the tests locally
```bash
composer install --working-dir=tests   # first time only
./run_tests.sh                          # starts php -S, runs HTTP tests with a cookie jar
```

## Rules
Individual assignment. Do not modify `tests/` or `.github/`. Official grading uses the instructor's pristine test copy.

# 🗳️ VoteSecure — Online Voting & Poll System
**PHP/MySQL | HTML/CSS | Secure Dual-Layer Vote Protection**

---

## 📁 Project Structure

```
voting_system/
├── index.php                   ← Public landing page
├── schema.sql                  ← Database schema + sample data
├── css/
│   └── style.css               ← Full design system (Navy + Gold aesthetic)
├── includes/
│   ├── config.php              ← DB connection, session helpers, CSRF, auth
│   ├── header.php              ← Shared navigation header
│   └── footer.php              ← Shared footer
├── voter/
│   ├── login.php               ← Voter authentication
│   ├── elections.php           ← List elections + voting progress
│   ├── vote.php                ← ⭐ CORE: Dual-layer protected ballot form
│   ├── my_votes.php            ← Voter's personal vote history
│   ├── results.php             ← Public real-time results (animated bars)
│   └── logout.php
└── admin/
    ├── login.php               ← Admin authentication
    ├── dashboard.php           ← Stats overview
    ├── elections.php           ← CRUD elections
    ├── candidates.php          ← CRUD candidates per position
    ├── voters.php              ← CRUD voters + enable/disable
    ├── positions.php           ← CRUD positions (President, etc.)
    ├── results.php             ← Admin results with turnout analytics
    └── logout.php
```

---

## ⚙️ Setup Instructions

### 1. Database
```sql
-- Import the schema (creates DB, tables, and sample data)
mysql -u root -p < schema.sql
```

### 2. Configure Connection
Edit `includes/config.php`:
```php
define('DB_HOST', 'localhost');
define('DB_NAME', 'voting_system');
define('DB_USER', 'your_mysql_user');
define('DB_PASS', 'your_mysql_password');
define('SITE_URL', 'http://localhost/voting_system');
```

### 3. Web Server
Place the `voting_system/` folder in your web root:
- **XAMPP**: `C:/xampp/htdocs/voting_system/`
- **WAMP**: `C:/wamp64/www/voting_system/`
- **Linux**: `/var/www/html/voting_system/`

### 4. Access
- Home: `http://localhost/voting_system/`
- Voter login: `http://localhost/voting_system/voter/login.php`
- Admin panel: `http://localhost/voting_system/admin/login.php`

---

## 🔑 Default Credentials

### Voters (password: `password`)
| Voter ID | Email | Name |
|----------|-------|------|
| VOT-001 | alice@student.edu | Alice Mukamana |
| VOT-002 | bob@student.edu | Bob Ingabire |
| VOT-003 | carol@student.edu | Carol Niyonsaba |

### Admin (password: `password`)
| Username | Name |
|----------|------|
| admin | System Administrator |

> ⚠️ **Change all passwords in production!**  
> Use `password_hash('yourpassword', PASSWORD_BCRYPT)` to generate new hashes.

---

## 🔐 Security Architecture (Dual-Layer Protection)

### Layer 1 — Database UNIQUE Constraint
```sql
UNIQUE KEY unique_vote_per_position (voter_id, election_id, position_id)
```
Makes it **structurally impossible** to insert a duplicate vote. Even if application logic is bypassed, the database rejects it with a `PDOException` (code `23000`).

### Layer 2 — PHP Session Tracking
```php
$sessionKey = "voted_{$voterId}_{$elId}";
$_SESSION[$sessionKey][] = $positionId;
```
Prevents **form resubmission attacks** (e.g., browser back button, duplicate POST). Checked before rendering the form.

### Additional Security
- **CSRF tokens** on every form (validated before processing)
- **Session regeneration** on login (prevents session fixation)
- **Prepared statements** throughout (prevents SQL injection)
- **`htmlspecialchars()`** on all output (prevents XSS)
- **Bcrypt password hashing** for voters and admins
- **`session.cookie_httponly`** enabled (prevents JS session theft)

---

## 📊 Key Database Relationships

```
elections ──< candidates >── positions
    │               │
    └──── votes ────┘
              │
           voters
```

- A `candidate` belongs to both an `election` AND a `position`
- A `vote` records `voter_id + election_id + candidate_id + position_id`
- The UNIQUE constraint is on `(voter_id, election_id, position_id)` — one vote per position per election per voter

---

## 🎯 Features

| Feature | Where |
|---------|-------|
| Voter registration & login | `voter/login.php` |
| Multi-position ballot | `voter/vote.php` |
| Real-time animated results | `voter/results.php` |
| Voting progress tracker | `voter/elections.php` |
| Vote history | `voter/my_votes.php` |
| Admin election CRUD | `admin/elections.php` |
| Admin candidate CRUD | `admin/candidates.php` |
| Admin voter management | `admin/voters.php` |
| Admin results + turnout % | `admin/results.php` |
| Duplicate vote prevention | DB + Session (dual-layer) |
| CSRF protection | All POST forms |

---

## 💡 Learning Outcomes

1. **Defence-in-depth**: Business rules enforced at BOTH application (PHP/session) AND database (UNIQUE constraints) layers
2. **PDO prepared statements**: Parameterized queries prevent SQL injection
3. **Session security**: Regeneration, HttpOnly cookies, CSRF tokens
4. **Aggregate SQL**: `COUNT`, `GROUP BY`, percentage calculations in PHP
5. **Transaction handling**: `beginTransaction()` + `rollBack()` for atomic vote inserts

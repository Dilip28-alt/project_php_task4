# Employee Onboarding Wizard 🚀

A complete, responsive 3-Step **Employee Onboarding Wizard** built with **PHP**, **MySQL**, **Bootstrap 5**, **JavaScript / jQuery**, and **PHP Sessions**.

---

## 📋 Project Overview

The Employee Onboarding Wizard guides new employees through a structured 3-step registration flow:

1. **Step 1: Personal Information** (Full Name, Email, Phone, Address)
2. **Step 2: Bank & Salary Details** (Bank Account Number, Bank Name, Annual Salary)
3. **Step 3: Tax Documents & Summary Review** (Tax ID / SSN, Complete Data Review)

Data is temporarily preserved inside **PHP Sessions** (`$_SESSION['onboarding_data']`) as the user moves back and forth between steps without losing any input. The final database insertion into MySQL occurs **ONLY when the user clicks Finish on Step 3**.

---

## 🔑 Project Credentials & Configuration

### Database Credentials
- **Host**: `127.0.0.1` (or `localhost`)
- **Port**: `3307` (XAMPP Default) / `3306` (Standard MySQL) *(Auto-detected by `db.php`)*
- **Database Name**: `employee_onboarding`
- **Table Name**: `onboarding_submissions`
- **Database Username**: `root`
- **Database Password**: `""` *(Empty string by default)*

> [!NOTE]
> If your MySQL root account requires a password, open `db.php` and set line 9:
> ```php
> $custom_password = 'your_mysql_password';
> ```

---

## 🔄 Application Workflow & Life Cycle

```text
  [ User Starts ]
         │
         ▼
 ┌─────────────────────────────────────────────────────────────┐
 │ STEP 1: Personal Information                                │
 │ Inputs: Full Name, Email, Phone, Address                    │
 │ Validation: Dynamic JS/jQuery regex & length checks         │
 │ Action (Next): Saves to $_SESSION['onboarding_data']       │
 └──────────────────────────────┬──────────────────────────────┘
                                │
                                ▼
 ┌─────────────────────────────────────────────────────────────┐
 │ STEP 2: Bank & Salary Details                               │
 │ Inputs: Bank Account No, Bank Name, Annual Salary           │
 │ Validation: Dynamic JS/jQuery numeric & length checks       │
 │ Action (Previous): Returns to Step 1 without data loss      │
 │ Action (Next): Saves to $_SESSION['onboarding_data']       │
 └──────────────────────────────┬──────────────────────────────┘
                                │
                                ▼
 ┌─────────────────────────────────────────────────────────────┐
 │ STEP 3: Tax Documents & Summary Review                      │
 │ Inputs: Tax ID / SSN + Dynamic Summary Card                 │
 │ Action (Previous): Returns to Step 2 without data loss      │
 │ Action (Finish): Validates Tax ID & triggers MySQL INSERT   │
 └──────────────────────────────┬──────────────────────────────┘
                                │
                                ▼
 ┌─────────────────────────────────────────────────────────────┐
 │ DATABASE INSERTION & SESSION RESET                          │
 │ Query: INSERT INTO onboarding_submissions (...) VALUES (...)│
 │ Execution: Prepared Statement via MySQLi                    │
 │ Action: Clears $_SESSION['onboarding_data']                 │
 │ Output: Renders Bootstrap Success Card                      │
 └──────────────────────────────┬──────────────────────────────┘
```

---

## 💻 Tech Stack & Dependencies

- **Backend**: PHP 8.0+
- **Database**: MySQL / MariaDB (Prepared Statements via MySQLi)
- **Frontend Framework**: Bootstrap 5.3 (CDN)
- **Icons**: Bootstrap Icons 1.11 (CDN)
- **Client Scripting**: JavaScript & jQuery 3.7 (CDN)
- **State Management**: PHP Sessions (`session_start()`)

---

## 🚀 Local Setup Instructions (XAMPP / WAMP)

### 1. Copy Files to Web Root
Copy the `employee-onboarding` project folder to:
- **XAMPP**: `C:\xampp\htdocs\employee-onboarding\`
- **WAMP**: `C:\wamp64\www\employee-onboarding\`

### 2. Start Web Server & Database
Start Apache and MySQL from your XAMPP/WAMP Control Panel.

### 3. Automatic Database Setup
`db.php` automatically creates the `employee_onboarding` database and `onboarding_submissions` table if they do not exist.

Alternatively, import `schema.sql` into phpMyAdmin (`http://localhost/phpmyadmin/`).

### 4. Access in Browser
Open your browser and visit:
```text
http://localhost/employee-onboarding/
```

---

## 📤 How to Push This Repository to GitHub

To publish this project on your GitHub account, follow these commands in your command prompt / terminal inside the project directory:

```bash
# 1. Initialize local Git repository
git init

# 2. Add all files to staging
git add .

# 3. Create initial commit
git commit -m "Initial commit: Complete Multi-Step Employee Onboarding Wizard"

# 4. Set main branch name
git branch -M main

# 5. Link your GitHub remote repository (replace URL with your GitHub repo link)
git remote add origin https://github.com/YOUR_USERNAME/employee-onboarding.git

# 6. Push code to GitHub
git push -u origin main
```
"# rough" 
"# project_php_task4" 
"# project_php_task4" 

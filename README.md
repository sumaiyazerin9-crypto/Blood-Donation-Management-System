# Online Blood Donation Management System

A database-driven web application designed to connect blood donors,
patients and hospitals through a centralized platform for managing
blood requests and donation records.

## Academic Information

| Information | Details |
|-------------|---------|
| University | Northern University Bangladesh |
| Course | Database Management System Lab |
| Course Code | CSE 2367 |
| Team Name | Real Panda |

## Team Members

| Member | Name | Student ID |
|--------|------|------------|
| 01 | Sumaiya Zerin | 41250102710 |
| 02 | Rajia Sultana Sinthia | 41250102688 |

## Project Objectives

- Simplify the process of finding available blood donors.
- Manage blood requests through registered hospitals.
- Maintain organized donor, patient and donation records.
- Track blood request status and fulfillment.
- Reduce manual record-keeping.
- Implement relational database concepts in a functional web application.

## Functional Modules

### 1. Donor Module

- Donor registration and login
- Personal profile and blood group information
- Donation availability management
- Donation history

### 2. Patient Module

- Patient registration and login
- Blood group and profile management
- Search available donors by blood group and district
- Submit blood requests to registered hospitals
- View blood request history and status

### 3. Hospital Module

- Hospital account login
- View incoming blood requests
- Approve or reject pending requests
- Record confirmed blood donations
- Track requested and donated blood bags
- Automatically update fulfilled requests

### 4. Admin Module

- Administrator login
- System overview and statistics
- Create hospital accounts
- View registered users and hospitals
- Monitor blood requests and donation records

## Technologies Used

| Technology | Purpose |
|------------|---------|
| HTML | Web page structure |
| CSS | User interface design |
| PHP | Server-side application logic |
| MySQL / MariaDB | Database management |
| PDO | Database connectivity |
| XAMPP | Local development environment |
| GitHub | Version control and collaboration |

## Database Design

The database consists of six relational tables connected through
primary keys and foreign keys.

### Database Tables

| Table | Description |
|-------|-------------|
| users | User accounts and authentication |
| donors | Donor profiles and availability |
| patients | Patient profiles |
| hospitals | Registered hospital information |
| blood_requests | Blood requests and their status |
| donations | Recorded blood donations |

### Database Views

| View | Description |
|------|-------------|
| donor_details | Combined user and donor information |
| patient_details | Combined user and patient information |
| hospital_details | Combined user and hospital information |

### Entity Relationship Diagram (ERD)

The following diagram represents the database entities,
attributes and relationships used in the system.

![Entity Relationship Diagram](ERD.png)

### Database Concepts Implemented

- Primary keys
- Foreign keys
- Unique constraints
- One-to-one relationships
- One-to-many relationships
- Relational database normalization
- INNER JOIN and LEFT JOIN
- Database views
- Aggregate functions
- Transactions
- INSERT, SELECT and UPDATE operations

## System Workflow

1. A donor registers and updates their availability.
2. A patient registers and searches for available donors.
3. The patient submits a blood request to a registered hospital.
4. The hospital reviews and approves or rejects the request.
5. The hospital records confirmed blood donations.
6. The request becomes fulfilled when the required number of
   blood bags has been recorded.
7. The administrator monitors users, hospitals, blood requests
   and donation records.

## Project Structure

    Blood-Donation-Management-System/
    |
    |-- assets/
    |   |-- css/
    |       |-- home.css
    |       |-- login.css
    |       |-- register.css
    |       |-- dashboard.css
    |       |-- search.css
    |       |-- request.css
    |       |-- my-requests.css
    |       |-- hospital.css
    |       |-- donation.css
    |       |-- admin.css
    |
    |-- config/
    |   |-- db.php
    |
    |-- includes/
    |   |-- functions.php
    |   |-- header.php
    |   |-- footer.php
    |
    |-- index.php
    |-- login.php
    |-- logout.php
    |-- register-donor.php
    |-- register-patient.php
    |-- dashboard.php
    |-- search-donors.php
    |-- create-request.php
    |-- my-requests.php
    |-- hospital-dashboard.php
    |-- record-donation.php
    |-- admin-dashboard.php
    |-- blood_donation_db.sql
    |-- ERD.png
    |-- README.md

## Installation and Setup

### Requirements

- XAMPP
- PHP with PDO MySQL support
- MySQL or MariaDB
- A web browser

### Step 1: Download the Project

Download the repository as a ZIP file and extract it.

Rename the extracted folder to:

    blood-donation-system

Place the folder inside:

    C:\xampp\htdocs\

### Step 2: Start XAMPP

Open the XAMPP Control Panel and start the following services:

- Apache
- MySQL

### Step 3: Create the Database

Open phpMyAdmin:

    http://localhost/phpmyadmin/

Create a new database named:

    blood_donation_db

### Step 4: Import the Database

1. Select the blood_donation_db database.
2. Open the Import tab.
3. Select blood_donation_db.sql from the project folder.
4. Complete the import.

### Step 5: Database Configuration

The database connection file is located at:

    config/db.php

Default local XAMPP configuration:

| Setting | Value |
|---------|-------|
| Host | 127.0.0.1 |
| Port | 3306 |
| Database | blood_donation_db |
| Username | root |
| Password | Empty |

Update these settings if your local environment differs.

### Step 6: Run the Project

Open the following address in your browser:

    http://localhost/blood-donation-system/

## Security Features

- Password hashing and verification
- PHP session-based authentication
- Role-based access control
- PDO prepared statements
- Server-side input validation
- CSRF protection
- HTML output escaping
- Transaction-based donation recording
- Duplicate donor prevention within the same blood request

## Future Improvements

- Email and SMS notifications
- Blood donation eligibility verification
- Donation interval management
- Geographic proximity-based donor searching
- Blood inventory management
- Online hospital verification

## Project Scope

This system has been developed for academic purposes using
demonstration data. It demonstrates the practical implementation
of database management concepts through a functional web application.

The system is not intended for live medical or clinical use.

---

Developed by **Team Real Panda**

Northern University Bangladesh

Database Management System Lab (CSE 2367)

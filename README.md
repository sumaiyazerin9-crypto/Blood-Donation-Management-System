# Online Blood Donation Management System

A database-driven web application designed to connect blood donors, patients and hospitals through a centralized platform for managing blood requests and donation records.

## Academic Information

| Information | Details |
|-------------|---------|
| University | Northern University Bangladesh |
| Department | Computer Science and Engineering |
| Course | Database Management System Lab |
| Course Code | CSE 2367 |
| Section | 5C |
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
- Maintain data integrity through relational database constraints.
- Implement database management concepts in a functional web application.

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
- Automatically update request status upon fulfillment

### 4. Admin Module

- Administrator login
- System overview and statistics
- Create hospital accounts
- View registered users and hospitals
- Monitor blood requests and donation records

## Application Screenshots

The following screenshots demonstrate the user interface and functional modules of the completed system.

### 1. Homepage

The main landing page introduces the system and provides access to registration and login.

![Homepage](db_screenshots/homepage.png)

### 2. Donor Dashboard

Donors can view their profile information, manage donation availability and track their donation history.

![Donor Dashboard](db_screenshots/donor-dashboard.png)

### 3. Patient Dashboard

Patients can manage their blood group information, search for available donors and access blood request services.

![Patient Dashboard](db_screenshots/patient-dashboard.png)

### 4. Patient Blood Requests

Patients can view submitted blood requests and monitor their current status.

![Patient Blood Requests](db_screenshots/patient-blood_request.png)

### 5. Hospital Dashboard

Hospitals can review incoming blood requests, approve or reject requests, record confirmed donations and monitor request fulfillment.

![Hospital Dashboard](db_screenshots/hospital-dashboard.png)

### 6. Admin Dashboard

Administrators can monitor system statistics, manage hospital account creation and view registered users, blood requests and donation records.

![Admin Dashboard](db_screenshots/admin-dashboard.png)

## Technologies Used

| Technology | Purpose |
|------------|---------|
| HTML | Web page structure |
| CSS | User interface design |
| PHP | Server-side application logic |
| MySQL / MariaDB | Database management |
| PDO | Database connectivity |
| XAMPP | Local development environment |
| phpMyAdmin | Database administration |
| Visual Studio Code | Code development |
| GitHub | Version control and collaboration |

## Database Design

The database consists of six relational tables, three database views and eight foreign key constraints.

Primary keys, foreign keys and unique constraints are used to maintain relationships and ensure data integrity.

### Database Tables

| Table | Description |
|-------|-------------|
| users | User accounts and authentication |
| donors | Donor profiles and availability |
| patients | Patient profiles |
| hospitals | Registered hospital information |
| blood_requests | Blood requests and their status |
| donations | Recorded blood donations |

### Database Operations

| Table | Operations |
|-------|------------|
| users | INSERT, SELECT |
| donors | INSERT, SELECT, UPDATE |
| patients | INSERT, SELECT, UPDATE |
| hospitals | INSERT, SELECT |
| blood_requests | INSERT, SELECT, UPDATE |
| donations | INSERT, SELECT |

DELETE operations are not implemented through the application. Existing donation and blood request records are retained for historical tracking.

### Database Views

| View | Description |
|------|-------------|
| donor_details | Combined user and donor information |
| patient_details | Combined user and patient information |
| hospital_details | Combined user and hospital information |

### JOIN Operations

The system uses INNER JOIN and LEFT JOIN operations to retrieve related information from multiple database tables.

| Functionality | Tables Involved |
|---------------|-----------------|
| User authentication | users, hospitals |
| Donor profile | users, donors |
| Patient profile | users, patients |
| Hospital profile | users, hospitals |
| Donor search | donors, users |
| Patient request history | users, patients, blood_requests, hospitals |
| Hospital request management | blood_requests, patients, users |
| Donor donation history | donations, blood_requests, hospitals |
| Admin donation records | donations, donors, users, blood_requests, hospitals |

These operations allow the system to retrieve meaningful information without unnecessarily duplicating data.

### Entity Relationship Diagram (ERD)

The following diagram represents the database entities, attributes and relationships used in the system.

![Entity Relationship Diagram](ERD.png)

### Database Concepts Implemented

- Primary keys
- Foreign keys
- Unique constraints
- Referential integrity
- One-to-one and one-to-many relationships
- Relational database normalization
- INNER JOIN and LEFT JOIN
- Database views
- Aggregate functions
- Subqueries
- Transactions
- INSERT, SELECT and UPDATE operations

## System Workflow

1. A donor registers and updates their availability.
2. A patient registers and searches for available donors by blood group and district.
3. The patient submits a blood request to a registered hospital.
4. The hospital reviews and approves or rejects the request.
5. The hospital records confirmed blood donations for approved requests.
6. The system tracks the number of recorded donations against the requested quantity.
7. The request automatically becomes fulfilled when the required number of blood bags has been recorded.
8. The administrator monitors users, hospitals, blood requests and donation records.

### Blood Request Status Flow

    Pending
       |
       |---- Rejected
       |
    Approved
       |
    Donation Recording
       |
    Fulfilled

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
    |-- db_screenshots/
    |   |-- homepage.png
    |   |-- donor-dashboard.png
    |   |-- patient-dashboard.png
    |   |-- patient-blood_request.png
    |   |-- hospital-dashboard.png
    |   |-- admin-dashboard.png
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

Update these settings if your local environment differs. The default configuration is intended for local development only.

### Step 6: Run the Project

Open the following address in your browser:

    http://localhost/blood-donation-system/

## Security and Data Integrity

- Password hashing and verification
- PHP session-based authentication
- Role-based access control
- PDO prepared statements to prevent SQL injection
- Server-side input validation
- CSRF protection
- HTML output escaping
- Unique email constraints
- Foreign key constraints
- Transaction-based account creation and donation recording
- Duplicate donor prevention within the same blood request
- Prevention of recording donations beyond the requested quantity

## Current Limitations

- The application is designed for local development using XAMPP.
- Donor searching is based on exact blood group and district filters.
- Clinical blood compatibility and donor eligibility screening are not implemented.
- Automated email and SMS notifications are not available.
- Blood inventory management is not included.

## Future Improvements

- Email and SMS notifications
- Blood donation eligibility verification
- Donation interval management
- Geographic proximity-based donor searching
- Blood inventory management
- Online hospital verification
- Secure online deployment

## Project Scope

This system has been developed for academic purposes using demonstration data. It demonstrates the practical implementation of database management concepts through a functional web application.

The system is not intended for live medical or clinical use.

---

Developed by **Team Real Panda**

Department of Computer Science and Engineering

Northern University Bangladesh

Database Management System Lab (CSE 2367)

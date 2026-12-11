# ROOTIFY – Hair Wellness Ecosystem

**Tagline:** *Your Hair Journey, Your Confidence.*

ROOTIFY is a full-stack digital hair wellness ecosystem connecting **Patients** and **Verified Dermatologists / Trichologists** through a single unified **PHP 8+ REST API** and **MySQL (`rootify_db`)** database, consumed simultaneously by a **Responsive Bootstrap 5 Website** and a **Native Java Android Application**.

---

## Project Architecture

```text
ROOTIFY/
├── ANDROID_APP/                # Android Studio project (Java 17, XML, Retrofit 2, Glide, Material 3)
│   ├── app/
│   │   ├── build.gradle
│   │   └── src/main/
│   │       ├── AndroidManifest.xml
│   │       ├── java/com/rootify/app/
│   │       │   ├── activities/ # 15 Activities (Auth, Patient, Doctor)
│   │       │   ├── adapters/   # 8 RecyclerView Adapters (Glide image loading)
│   │       │   ├── api/        # ApiClient & RootifyApiService
│   │       │   ├── models/     # Gson Request/Response DTOs
│   │       │   └── utils/      # SessionManager, FileUtils, ErrorUtils
│   │       └── res/            # XML layouts, values, drawables, FileProvider paths
│   ├── build.gradle
│   ├── settings.gradle
│   ├── gradle.properties
│   └── local.properties
│
├── WEBSITE/                    # Responsive Website (HTML5, CSS3, Bootstrap 5, JS Fetch, Chart.js)
│   ├── css/rootify.css         # Design System (White, Soft Green, Dark Green, Light Beige)
│   ├── js/rootify-api.js       # Shared API Client + JWT Auth Guard
│   ├── includes/               # Shared Navbar, Footer, Portal Sidebar Shell
│   ├── auth/                   # login.php, register.php, register-patient.php, register-doctor.php
│   ├── patient/                # 8 Patient Portal pages
│   ├── doctor/                 # 8 Doctor Command Center & Clinical pages
│   ├── index.php               # Public Home Page
│   ├── about.php               # About Rootify
│   ├── how-it-works.php        # How It Works
│   ├── features.php            # Hair Wellness Features
│   ├── doctors.php             # Public Verified Doctor Directory
│   └── contact.php             # Contact & Support
│
├── BACKEND/                    # PHP 8+ RESTful API + MySQL Schema
│   ├── config/                 # config.php, database.php, jwt.php, helpers.php,
│   │                           # auth_middleware.php, diagnostic_engine.php, treatment_helper.php
│   ├── api/
│   │   ├── health.php
│   │   ├── notifications.php
│   │   ├── auth/               # register.php, login.php, logout.php, profile.php
│   │   ├── patient/            # patient_dashboard.php, update_profile.php,
│   │   │                       # submit_assessment.php, assessment_history.php
│   │   ├── gallery/            # upload_image.php, get_images.php, delete_image.php
│   │   ├── appointments/       # get_doctors.php, get_available_slots.php, create_slot.php,
│   │   │                       # book_appointment.php, update_appointment.php, appointment_history.php
│   │   ├── treatments/         # add_treatment.php, mark_completed.php, get_calendar.php, get_compliance.php
│   │   └── doctor/             # doctor_dashboard.php, get_patients.php, get_patient_details.php,
│   │                           # get_patient_timeline.php, manage_slots.php,
│   │                           # manage_appointments.php, doctor_profile.php
│   ├── uploads/                # Secure image storage (.htaccess disables PHP execution)
│   └── database.sql            # 13 relational tables + seed test data
│
├── API_DOCUMENTATION.md        # Complete endpoint reference
├── TESTING.md                  # End-to-end & cross-platform verification guide
└── README.md                   # This setup guide
```

---

## Setup Instructions (XAMPP + Website + Android)

### 1. Deploy Backend & Website on XAMPP
1. Install **XAMPP** (PHP 8.0+ & MySQL/MariaDB).
2. Copy or link the `ROOTIFY` folder into `C:\xampp\htdocs\ROOTIFY` (or configure an Apache Alias/VirtualHost pointing to `ROOTIFY`).
3. Start **Apache** and **MySQL** from the XAMPP Control Panel.

### 2. Import MySQL Database (`rootify_db`)
1. Open **phpMyAdmin** (`http://localhost/phpmyadmin`).
2. Click **Import** and choose `ROOTIFY/BACKEND/database.sql` (or run via MySQL CLI):
   ```sql
   SOURCE C:/xampp/htdocs/ROOTIFY/BACKEND/database.sql;
   ```
3. Verify that database `rootify_db` contains all **13 tables**:
   `users`, `patient_profiles`, `doctor_profiles`, `doctor_verifications`, `hair_assessments`, `assessment_answers`, `clinical_images`, `doctor_availability`, `appointments`, `treatments`, `treatment_logs`, `consultations`, `notifications`.

### 3. Configure Backend (Optional)
Default XAMPP credentials are preconfigured in `BACKEND/config/config.php`:
- Host: `127.0.0.1`
- Port: `3306`
- Database: `rootify_db`
- User: `root`
- Password: `""` (empty)
- Override using environment variables (`ROOTIFY_DB_HOST`, `ROOTIFY_DB_NAME`, `ROOTIFY_DB_USER`, `ROOTIFY_DB_PASS`, `ROOTIFY_JWT_SECRET`) or edit `BACKEND/config/config.php`.

Check backend health:
- Open `http://localhost/ROOTIFY/BACKEND/api/health.php` in your browser. Expect `"success": true` and `"database": "connected"`.

### 4. Launch the Website
- Public Homepage: `http://localhost/ROOTIFY/WEBSITE/index.php`
- Login Portal: `http://localhost/ROOTIFY/WEBSITE/auth/login.php`

### 5. Build & Run the Android App
1. Open **Android Studio** -> **Open** -> select `ROOTIFY/ANDROID_APP`.
2. Ensure `ANDROID_APP/local.properties` points to your local Android SDK (`sdk.dir=C\:\\Users\\reeth\\AppData\\Local\\Android\\Sdk`).
3. Sync Gradle and run on an **Android Emulator** (API 24–34):
   - Default API base URL is `http://10.0.2.2/ROOTIFY/BACKEND/api/` (Android Emulator maps `10.0.2.2` to host `localhost`).
4. **Testing on a Physical Android Phone (Same Wi-Fi):**
   - Find your PC's IPv4 address (`ipconfig`), e.g. `192.168.1.25`.
   - On the Android Login screen, tap **"Configure Backend API Server URL"** and set `http://192.168.1.25/ROOTIFY/BACKEND/api/`.

---

## Sample Demo Accounts (Seeded in `database.sql`)

All seeded accounts share the password: **`password`**

| Role | Email | Status | Notes |
|---|---|---|---|
| **Patient** | `patient@rootify.com` | Active | Has sample assessment, upcoming slot, serum log |
| **Patient** | `priya@rootify.com` | Active | Secondary patient account |
| **Doctor** | `doctor@rootify.com` | `approved` | Dr. Ananya Sharma — full access to assigned patient Aarav Patel |
| **Doctor** | `vikram@rootify.com` | `approved` | Dr. Vikram Mehta — verified specialist with open slots |
| **Doctor** | `pending.doctor@rootify.com` | `pending` | Demonstrates verification gate blocking patient medical record access |

---

## Clinical & Ethical Safeguards
- **Preliminary Assessment Disclaimer:** The 13-question AI-inspired hair diagnostic engine computes a transparent rule-based wellness score (`0–39`, categorized into Low `0–13`, Moderate `14–25`, High `26–39`). It explicitly informs patients that this is **not a medical diagnosis** and to consult a qualified dermatologist.
- **No Automated Prescriptions:** The Serum Calendar never recommends medicines or dosages automatically; schedules are entered by patients based on their doctor's guidance.
- **Doctor Verification & Patient Privacy:** Doctors must have `verification_status = 'approved'` AND an active consultation relationship (`appointments` row in `Pending`, `Approved`, or `Completed`) to access a patient's diagnostic answers, clinical photos, or timeline.
- **Double-Booking Prevention:** `book_appointment.php` uses MySQL InnoDB transactions (`BEGIN` + `SELECT ... FOR UPDATE`) to atomically lock and reserve slots.

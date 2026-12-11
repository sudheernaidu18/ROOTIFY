# ROOTIFY – End-to-End & Cross-Platform Testing Guide

This checklist covers functional, security, and cross-platform synchronization tests across **Website**, **Android**, **PHP REST API**, and **MySQL (`rootify_db`)**.

---

## Pre-Flight Environment Checks
1. Ensure XAMPP Apache and MySQL are running.
2. Import `BACKEND/database.sql` into `rootify_db`.
3. Verify `http://localhost/ROOTIFY/BACKEND/api/health.php` returns HTTP 200 with `"database": "connected"`.

---

## Test Suite 1: Cross-Platform Authentication & Role Gates
1. **Register on Android, Login on Website:**
   - Open Android App -> `Register` -> `Patient` -> register a new user (e.g., `rohan@test.com`).
   - Open Website `auth/login.php` -> sign in with `rohan@test.com`.
   - **Expected:** Website logs in to `patient/dashboard.php` showing the same full name and email.
2. **Doctor Verification Gate:**
   - Login on Website or Android as `pending.doctor@rootify.com` (password: `password`).
   - **Expected:** Dashboard displays the **Verification Pending** banner (`restricted: true`). Calling `GET /doctor/get_patients.php` returns HTTP `403`.
3. **Unauthorized Patient Record Protection:**
   - Login as approved doctor `vikram@rootify.com` and request `GET /doctor/get_patient_details.php?patient_id=1` (Aarav Patel has no appointment with Dr. Vikram).
   - **Expected:** HTTP `403 Access denied`.

---

## Test Suite 2: 13-Question AI Hair Diagnostic Engine
1. Login as `patient@rootify.com` on Website (`patient/diagnostic-quiz.php`) or Android (`DiagnosticQuizActivity`).
2. Verify **all 13 questions** render (Family history through Physical activity level).
3. Attempt submitting with fewer than 13 answers -> verify client & backend (`422`) reject incomplete submission.
4. Submit all 13 answers:
   - Low-risk options (`0`–`1` pts each) -> score `0–13` -> `Low Risk`.
   - High-risk options (`2`–`3` pts each) -> score `26–39` -> `High Risk`.
5. Confirm the clinical disclaimer ("preliminary assessment, not a medical diagnosis") is prominently displayed and assessment history persists across Android & Website.

---

## Test Suite 3: Four-Angle Clinical Gallery Sync (Android -> Website)
1. In the Android App, open **Four-Angle Clinical Hair Gallery**.
2. Select `Vertex`, capture via Camera or pick from Gallery, add notes, and upload.
3. Open the Website as the same patient (`patient/clinical-gallery.php`) AND as authorized Dr. Ananya Sharma (`doctor@rootify.com` -> `doctor/patient-details.php?patient_id=1`).
4. **Expected:** The newly uploaded `Vertex` photo appears immediately in both patient gallery and authorized doctor's patient timeline.
5. Verify security: Uploading a `.php` or `> 5MB` file to `upload_image.php` returns HTTP `422`.

---

## Test Suite 4: Appointment Marketplace & Double-Booking Prevention
1. **Doctor Publishes Slot on Website -> Visible on Android:**
   - Login on Website as `doctor@rootify.com` -> `Availability Slots` -> create a slot for tomorrow `17:00 - 17:30`.
   - On Android App (logged in as `patient@rootify.com`), open **Appointment Marketplace** -> select Dr. Ananya Sharma.
   - **Expected:** The `17:00 - 17:30` slot appears immediately.
2. **Double-Booking Prevention:**
   - Book that slot from Android (`POST /appointments/book_appointment.php`).
   - Attempt to book the exact same `slot_id` from Website or Postman.
   - **Expected:** HTTP `409 Conflict` ("already been booked") due to `SELECT ... FOR UPDATE` transaction locking.
3. **Approve / Reject / Complete Lifecycle:**
   - Doctor approves -> status changes to `Approved`.
   - Doctor marks `Completed` with clinical summary -> consultation note appears in Patient's Appointment History and Progress Timeline.
   - If patient cancels an upcoming appointment -> slot `is_booked` resets to `0`.

---

## Test Suite 5: Serum Calendar & Compliance Formula
1. Login as `patient@rootify.com` -> open **Serum Calendar** (`patient/serum-calendar.php` or `SerumCalendarActivity`).
2. Add a doctor-advised treatment starting `10 days ago`.
3. Log 9 completed days and 1 missed day -> verify Compliance Score equals `90%` (`9 / 10 * 100`).
4. Mark today as completed on Android -> refresh Website Serum Calendar -> verify compliance % and daily streak update identically.

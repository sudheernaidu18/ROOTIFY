# ROOTIFY – REST API Documentation

**Base URL (Local Web):** `http://localhost/ROOTIFY/BACKEND/api/`  
**Base URL (Android Emulator):** `http://10.0.2.2/ROOTIFY/BACKEND/api/`

All protected endpoints require header:
```http
Authorization: Bearer <JWT_TOKEN>
```

Standard JSON envelope:
```json
{
  "success": true,
  "message": "Human-readable status message",
  "data": {}
}
```

---

## 1. Health & Notifications
- `GET /health.php` — Verifies API & MySQL connectivity.
- `GET /notifications.php` — Lists current user's notifications and unread count (Auth required).
- `POST /notifications.php` — Marks notification(s) as read (`{"notification_id": 1}` or `{}` for all).

---

## 2. Authentication (`/auth/`)
| Endpoint | Method | Auth | Request Fields | Description |
|---|---|---|---|---|
| `/auth/register.php` | `POST` | Public | Common: `role` (`patient`\|`doctor`), `full_name`, `email`, `phone`, `password`, `confirm_password`. Patient: `age`, `gender`. Doctor: `qualification`, `specialization`, `years_of_experience`, `clinic_name`, optional `license_number`. | Creates user + role profile (`password_hash` BCRYPT) and returns JWT. |
| `/auth/login.php` | `POST` | Public | `email`, `password`, optional `role`. | Verifies password (`password_verify`), returns JWT & user profile. |
| `/auth/logout.php` | `POST` | Bearer | — | Increments `users.token_version` & destroys PHP session to revoke token. |
| `/auth/profile.php` | `GET` | Bearer | — | Returns user profile, verification status (for doctors), and unread count. |
| `/auth/profile.php` | `POST` | Bearer | `action="change_password"`, `current_password`, `new_password`, `confirm_password` OR multipart `profile_image`. | Updates password or profile image. |

---

## 3. Patient Endpoints (`/patient/`)
| Endpoint | Method | Role | Description |
|---|---|---|---|
| `/patient/patient_dashboard.php` | `GET` | Patient | Aggregated welcome, profile, latest risk tier, latest clinical image, compliance %, streak, upcoming appointments, and daily reminders. |
| `/patient/update_profile.php` | `POST` / `PUT` | Patient | Updates `full_name`, `phone`, `age`, `gender`, `blood_group`, `medical_history`, `allergies`, `hair_goals`, `emergency_contact`. |
| `/patient/submit_assessment.php` | `GET` | Public/Auth | Returns the exact 13 diagnostic questions, choices, scoring rubric (`0–39`), and clinical disclaimer. |
| `/patient/submit_assessment.php` | `POST` | Patient | Accepts `{"answers": [{"question_number": 1, "selected_option": "one_side"}, ...13 items]}`. Evaluates transparent score (`Low: 0–13`, `Moderate: 14–25`, `High: 26–39`), stores `hair_assessments` + 13 `assessment_answers`, returns breakdown & disclaimer. |
| `/patient/assessment_history.php` | `GET` | Patient | Lists all historical assessments with 13-question breakdowns. Optional `?assessment_id=`. |

---

## 4. Clinical Gallery (`/gallery/`)
| Endpoint | Method | Role | Description |
|---|---|---|---|
| `/gallery/upload_image.php` | `POST` (multipart) | Patient | Fields: `image` (JPG/PNG/WEBP <= 5MB), `angle` (`Frontal`, `Left Lateral`, `Right Lateral`, `Vertex`), optional `capture_date`, `notes`. Validates MIME with `finfo` + `getimagesize()`. |
| `/gallery/get_images.php` | `GET` | Patient / Approved Doctor | Returns flat list, `by_date` grouped array, and `comparisons` (earliest vs latest per angle). Doctors must pass `?patient_id=` and be authorized. Optional `?angle=` & `?date=`. |
| `/gallery/delete_image.php` | `DELETE` / `POST` | Patient | `{"image_id": 5}` or `?image_id=5`. Deletes DB record and unlinks image file. |

---

## 5. Appointments Marketplace (`/appointments/`)
| Endpoint | Method | Role | Description |
|---|---|---|---|
| `/appointments/get_doctors.php` | `GET` | Public/Auth | Lists verified (`approved`) doctors with specialization, experience, clinic, fee, and `available_slots_count`. Supports `?search=` and `?specialization=`. |
| `/appointments/get_available_slots.php` | `GET` | Public/Auth | Lists open future slots (`is_booked = 0`) for `?doctor_id=` and optional `?date=`. |
| `/appointments/create_slot.php` | `POST` | Approved Doctor | Publishes slot (`slot_date`, `start_time`, `end_time`, `slot_notes`) with overlap validation. |
| `/appointments/book_appointment.php` | `POST` | Patient | Body: `{"slot_id": 3, "reason": "..."}`. Uses `BEGIN` + `SELECT ... FOR UPDATE` transaction to prevent double booking. |
| `/appointments/update_appointment.php` | `POST` / `PUT` | Patient / Approved Doctor | Patient sets `status: "Cancelled"` (releases slot). Doctor sets `Approved`, `Rejected` (releases slot), or `Completed` (stores consultation summary). |
| `/appointments/appointment_history.php` | `GET` | Patient / Approved Doctor | Lists appointments with optional `?status=` filter and consultation notes. |

---

## 6. Treatment Tracker / Serum Calendar (`/treatments/`)
Compliance formula:
$$\text{Compliance Score} = \left(\frac{\text{Completed Treatment Days}}{\text{Scheduled Treatment Days}}\right) \times 100$$

| Endpoint | Method | Role | Description |
|---|---|---|---|
| `/treatments/add_treatment.php` | `POST` / `DELETE` | Patient | Adds doctor-advised treatment (`treatment_name`, `prescribed_by`, `frequency_per_day`, `schedule_time`, `start_date`, `end_date`, `instructions`) or deactivates (`action: "deactivate"`, `treatment_id`). |
| `/treatments/mark_completed.php` | `POST` | Patient | Marks `treatment_id` for `log_date` (`YYYY-MM-DD`) as `completed` or `missed` (`ON DUPLICATE KEY UPDATE`) and returns updated compliance % and daily streak. |
| `/treatments/get_calendar.php` | `GET` | Patient | Returns `?month=YYYY-MM` day-by-day grid statuses (`completed`, `missed`, `scheduled`, `none`), weekly progress, active treatments, and streak. |
| `/treatments/get_compliance.php` | `GET` | Patient | Returns compliance metrics, weekly progress, and today's unlogged reminders. |

---

## 7. Doctor Modules (`/doctor/`)
All doctor patient-record endpoints require `verification_status = 'approved'` and an active patient relationship (`canDoctorAccessPatient`).

| Endpoint | Method | Role | Description |
|---|---|---|---|
| `/doctor/doctor_dashboard.php` | `GET` | Doctor | If pending verification, returns `restricted: true`. If approved, returns 6 summary metrics, pending requests, upcoming schedule, and chart datasets. |
| `/doctor/get_patients.php` | `GET` | Approved Doctor | Lists authorized patients, searchable by `?search=` (name, email, or numeric ID). |
| `/doctor/get_patient_details.php` | `GET` | Approved Doctor | `?patient_id=1` — Returns patient profile, medical history, assessments + 13 answers, 4-angle images, compliance %, and appointment history. |
| `/doctor/get_patient_timeline.php` | `GET` | Patient / Approved Doctor | Chronological milestones + side-by-side baseline vs latest angle comparison pairs. Doctors pass `?patient_id=`. |
| `/doctor/manage_slots.php` | `GET`/`POST`/`PUT`/`DELETE` | Approved Doctor | Full CRUD for doctor's availability slots (`PUT`/`DELETE` restricted to unbooked slots). |
| `/doctor/manage_appointments.php` | `GET`/`POST`/`PUT` | Approved Doctor | Lists patient requests (`?status=`) and updates status (`Approved`, `Rejected`, `Completed` with consultation summary). |
| `/doctor/doctor_profile.php` | `GET`/`POST`/`PUT` | Doctor | Views or updates doctor qualification, specialization, experience, clinic details, fee, bio, and verification status. |
